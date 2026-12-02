<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\ArticleRepositoryInterface;
use App\Dto\ArticleFilterDto;
use App\Models\Article;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * @template Article
 */
class ArticleRepository implements ArticleRepositoryInterface
{
    public function findByFilter(ArticleFilterDto $dto): Collection
    {
        $articles = Article::query()->with('tags');

        $tagsIds = $dto->getTagsIds();
        if ($tagsIds !== null && $tagsIds !== []) {
            $articles->whereHas('tags', function (Builder $query) use ($tagsIds): void {
                $query->whereIn('tags.id', $tagsIds);
            });
        }

        $name = $dto->getName();
        if ($name !== null && $name !== '') {
            // ponytail: escape LIKE wildcards in user input, paginate if list grows
            $articles->where('name', 'LIKE', '%' . addcslashes($name, '%_\\') . '%');
        }

        return $articles->orderBy('articles.id')->limit($dto->getLimit())->get();
    }

    public function findWithTags(int $id): Article
    {
        return Article::with('tags')->findOrFail($id);
    }

    /**
     * @param array<int, array{name: string}> $tags
     */
    public function createWithTags(string $name, array $tags = []): Article
    {
        return DB::transaction(function () use ($name, $tags): Article {
            $article = Article::create(['name' => $name]);
            $article->tags()->sync($this->resolveTagIds($tags));

            return $article->load('tags');
        });
    }

    /**
     * @param array<int, array{name: string}>|null $tags
     */
    public function updateWithTags(int $id, string $name, ?array $tags = null): Article
    {
        return DB::transaction(function () use ($id, $name, $tags): Article {
            $article = Article::findOrFail($id);
            $article->update(['name' => $name]);
            if ($tags !== null) {
                $article->tags()->sync($this->resolveTagIds($tags));
            }

            return $article->load('tags');
        });
    }

    public function delete(int $id): void
    {
        Article::findOrFail($id)->delete();
    }

    /**
     * @param array<int, array<string, mixed>> $tags
     * @return int[]
     */
    private function resolveTagIds(array $tags): array
    {
        $names = [];
        foreach ($tags as $tagData) {
            if (isset($tagData['name']) && is_string($tagData['name'])) {
                $name = trim($tagData['name']);
                if ($name !== '') {
                    $names[] = $name;
                }
            }
        }

        $names = array_values(array_unique($names));
        if ($names === []) {
            return [];
        }

        // One lookup for existing names; one insert per genuinely missing name.
        $idsByName = [];
        foreach (Tag::whereIn('name', $names)->get(['id', 'name']) as $row) {
            $idsByName[$row->name] = $row->id;
        }

        foreach (array_diff($names, array_keys($idsByName)) as $name) {
            try {
                $idsByName[$name] = Tag::firstOrCreate(['name' => $name])->id;
            } catch (QueryException $e) {
                // Another process created this name between our lookup and insert.
                if ($this->isUniqueConstraint($e)) {
                    $idsByName[$name] = Tag::where('name', $name)->firstOrFail()->id;
                    continue;
                }
                throw $e;
            }
        }

        return array_values(array_unique($idsByName));
    }

    private function isUniqueConstraint(QueryException $e): bool
    {
        $message = (string) $e->getMessage();

        return str_contains($message, '1062') || str_contains($message, '23000');
    }
}
