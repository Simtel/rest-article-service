<?php

namespace App\Http\Controllers;

use App\Http\Resources\TagResource;
use App\Models\Tag;
use App\Services\Validation\TagValidationService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TagController extends ApiController
{
    public function __construct(
        private readonly TagValidationService $validationService
    ) {
    }

    /**
     * Create a new tag.
     */
    public function create(Request $request): JsonResponse
    {
        $validatedData = $this->validationService->validateCreate($request);

        try {
            $tag = Tag::create([
                'name' => $validatedData['name']
            ]);
        } catch (QueryException $e) {
            if (str_contains((string) $e->getMessage(), '1062') || str_contains((string) $e->getMessage(), '23000')) {
                return $this->error('The name has already been taken.', JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
            }
            throw $e;
        }

        return $this->created(TagResource::make($tag));
    }

    /**
     * Update the specified tag.
     */
    public function update(int $id, Request $request): JsonResponse
    {
        $validatedData = $this->validationService->validateUpdate($request, $id);

        $tag = Tag::findOrFail($id);

        try {
            $tag->update([
                'name' => $validatedData['name']
            ]);
        } catch (QueryException $e) {
            if (str_contains((string) $e->getMessage(), '1062') || str_contains((string) $e->getMessage(), '23000')) {
                return $this->error('The name has already been taken.', JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
            }
            throw $e;
        }

        return $this->success(TagResource::make($tag));
    }

    /**
     * Display the specified tag.
     */
    public function show(int $id): JsonResponse
    {
        $tag = Tag::findOrFail($id);

        return $this->success(TagResource::make($tag));
    }

    /**
     * Display a list of all tags.
     */
    public function index(): JsonResponse
    {
        $tags = Tag::query()->orderBy('id')->limit(100)->get();

        return $this->success(TagResource::collection($tags));
    }

    /**
     * Remove the specified tag.
     */
    public function delete(int $id): JsonResponse
    {
        $tag = Tag::findOrFail($id);
        $tag->delete();

        return $this->success(['success' => true]);
    }
}
