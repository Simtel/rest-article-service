<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\ArticleRepositoryInterface;
use App\Dto\ArticleFilterDto;
use App\Models\Article;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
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

        return $articles->limit($dto->getLimit())->get();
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
        $ids = [];
        foreach ($tags as $tagData) {
            if (isset($tagData['name']) && is_string($tagData['name'])) {
                $ids[] = Tag::firstOrCreate(['name' => $tagData['name']])->id;
            }
        }

        return array_values(array_unique($ids));
    }
}
