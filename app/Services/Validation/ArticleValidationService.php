<?php

namespace App\Services\Validation;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ArticleValidationService extends BaseValidationService
{
    private const array CREATE_RULES = [
        'name' => 'required|string|max:255|unique:articles,name',
        'tags' => 'sometimes|array',
        'tags.*.name' => 'required|string|max:255'
    ];

    private const array LIST_RULES = [
        'tags' => 'sometimes|array',
        'tags.*.id' => 'required|integer',
        'name' => 'sometimes|string|max:255',
        'limit' => 'sometimes|integer|min:1|max:1000'
    ];

    /**
     * @param Request $request
     * @return array{name: string, tags?: array<int, array{name: string}>}
     * @throws ValidationException
     */
    public function validateCreate(Request $request): array
    {
        /** @var array{name: string, tags?: array<int, array{name: string}>} $validated */
        $validated = $this->validate($request, self::CREATE_RULES);

        return $validated;
    }

    /**
     * @param Request $request
     * @param mixed ...$args First arg is the article id to ignore in the unique check.
     * @return array{name: string, tags?: array<int, array{name: string}>}
     * @throws ValidationException
     */
    public function validateUpdate(Request $request, mixed ...$args): array
    {
        /** @var array{name: string, tags?: array<int, array{name: string}>} $validated */
        $validated = $this->validate($request, [
            'name' => ['required', 'string', 'max:255', Rule::unique('articles', 'name')->ignore($args[0] ?? null)],
            'tags' => 'sometimes|array',
            'tags.*.name' => 'required|string|max:255'
        ]);

        return $validated;
    }

    /**
     * @param Request $request
     * @return array{tags?: array<int, array{id: int}>, name?: string, limit?: int}
     * @throws ValidationException
     */
    public function validateList(Request $request): array
    {
        /** @var array{tags?: array<int, array{id: int}>, name?: string, limit?: int} $validated */
        $validated = $this->validate($request, self::LIST_RULES);

        return $validated;
    }
}
