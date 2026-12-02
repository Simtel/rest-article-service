<?php

namespace App\Http\Controllers;

use App\Contracts\ArticleRepositoryInterface;
use App\Dto\ArticleFilterDto;
use App\Http\Resources\ArticleResource;
use App\Services\Validation\ArticleValidationService;
use Illuminate\Database\QueryException;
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
        return $this->success(ArticleResource::make($this->articleRepository->findWithTags($id)));
    }

    /**
     * Create a new article with optional tags.
     */
    public function create(Request $request): JsonResponse
    {
        $validatedData = $this->validationService->validateCreate($request);

        try {
            $article = $this->articleRepository->createWithTags(
                $validatedData['name'],
                $validatedData['tags'] ?? []
            );
        } catch (QueryException $e) {
            if (str_contains((string) $e->getMessage(), '1062') || str_contains((string) $e->getMessage(), '23000')) {
                return $this->error('The name has already been taken.', JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
            }
            throw $e;
        }

        return $this->created(ArticleResource::make($article));
    }

    /**
     * Update the specified article.
     */
    public function update(int $id, Request $request): JsonResponse
    {
        $validatedData = $this->validationService->validateUpdate($request, $id);

        try {
            $article = $this->articleRepository->updateWithTags(
                $id,
                $validatedData['name'],
                $validatedData['tags'] ?? null
            );
        } catch (QueryException $e) {
            if (str_contains((string) $e->getMessage(), '1062') || str_contains((string) $e->getMessage(), '23000')) {
                return $this->error('The name has already been taken.', JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
            }
            throw $e;
        }

        return $this->success(ArticleResource::make($article));
    }

    /**
     * Remove the specified article.
     */
    public function delete(int $id): JsonResponse
    {
        $this->articleRepository->delete($id);

        return $this->success(['success' => true]);
    }

    /**
     * Display a list of articles with optional filtering.
     */
    public function showlist(Request $request): JsonResponse
    {
        $validatedData = $this->validationService->validateList($request);

        $filterDto = new ArticleFilterDto();

        if (!empty($validatedData['tags'])) {
            /** @var int[] $tagIds */
            $tagIds = array_column($validatedData['tags'], 'id');
            $tagIds = array_filter(array_map(fn ($id): int => (int)$id, $tagIds));
            if (!empty($tagIds)) {
                $filterDto->setTagsIds($tagIds);
            }
        }

        if (!empty($validatedData['name'])) {
            $trimmedName = trim($validatedData['name']);
            if ($trimmedName !== '') {
                $filterDto->setName($trimmedName);
            }
        }

        if (isset($validatedData['limit'])) {
            $filterDto->setLimit((int) $validatedData['limit']);
        }

        $articles = $this->articleRepository->findByFilter($filterDto);

        return $this->success(ArticleResource::collection($articles));
    }
}
