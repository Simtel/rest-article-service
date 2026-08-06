<?php

namespace App\Http\Controllers;

use App\Contracts\ArticleRepositoryInterface;
use App\Dto\ArticleFilterDto;
use App\Http\Resources\ArticleResource;
use App\Models\Article;
use App\Models\Tag;
use App\Services\Validation\ArticleValidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArticleController extends ApiController
{
    public function __construct(
        private readonly ArticleValidationService $validationService,
        private readonly ArticleRepositoryInterface $articleRepository
    ) {
    }

    /**
     * Display the specified article with its tags.
     */
    public function show(int $id): JsonResponse
    {
        $article = Article::whereId($id)->with('tags')->firstOrFail();

        return $this->success(ArticleResource::make($article));
    }

    /**
     * Create a new article with optional tags.
     */
    public function create(Request $request): JsonResponse
    {
        $validatedData = $this->validationService->validateCreate($request);

        $article = Article::create([
            'name' => $validatedData['name']
        ]);

        if (!empty($validatedData['tags']) && is_array($validatedData['tags'])) {
            $this->attachTagsToArticle($article, $validatedData['tags']);
        }

        return $this->created(ArticleResource::make($article->load('tags')));
    }

    /**
     * Update the specified article.
     */
    public function update(int $id, Request $request): JsonResponse
    {
        $validatedData = $this->validationService->validateUpdate($request);

        $article = Article::findOrFail($id);
        $article->update([
            'name' => $validatedData['name']
        ]);

        if (isset($validatedData['tags']) && is_array($validatedData['tags'])) {
            $article->tags()->detach();
            $this->attachTagsToArticle($article, $validatedData['tags']);
        }

        return $this->success(ArticleResource::make($article->load('tags')));
    }

    /**
     * Remove the specified article.
     */
    public function delete(int $id): JsonResponse
    {
        $article = Article::findOrFail($id);
        $article->delete();

        return $this->success(['success' => true]);
    }

    /**
     * Display a list of articles with optional filtering.
     */
    public function showlist(Request $request): JsonResponse
    {
        $validatedData = $this->validationService->validateList($request);

        $filterDto = new ArticleFilterDto();

        if (!empty($validatedData['tags']) && is_array($validatedData['tags'])) {
            /** @var int[] $tagIds */
            $tagIds = array_column($validatedData['tags'], 'id');
            $tagIds = array_filter(array_map(fn ($id): int => (int)$id, $tagIds));
            if (!empty($tagIds)) {
                $filterDto->setTagsIds($tagIds);
            }
        }

        if (!empty($validatedData['name']) && is_string($validatedData['name'])) {
            $trimmedName = trim($validatedData['name']);
            if ($trimmedName !== '') {
                $filterDto->setName($trimmedName);
            }
        }

        $articles = $this->articleRepository->findByFilter($filterDto);

        return $this->success(ArticleResource::collection($articles));
    }

    /**
     * Attach tags to an article.
     *
     * @param Article $article
     * @param mixed[] $tags
     * @return void
     */
    private function attachTagsToArticle(Article $article, array $tags): void
    {
        foreach ($tags as $tagData) {
            if (is_array($tagData) && isset($tagData['name']) && is_string($tagData['name'])) {
                $tag = Tag::firstOrCreate(['name' => $tagData['name']]);
                $article->tags()->save($tag);
            }
        }
    }
}
