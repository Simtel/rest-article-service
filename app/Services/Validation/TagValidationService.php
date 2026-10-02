<?php

namespace App\Services\Validation;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TagValidationService extends BaseValidationService
{
    /**
     * @param Request $request
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function validateCreate(Request $request): array
    {
        /** @var array<string, mixed> */
        return $this->validate($request, [
            'name' => 'required|string|max:255|unique:tags,name'
        ]);
    }

    /**
     * @param Request $request
     * @param mixed ...$args First arg is the tag id to ignore in the unique check.
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function validateUpdate(Request $request, mixed ...$args): array
    {
        /** @var array<string, mixed> */
        return $this->validate($request, [
            'name' => ['required', 'string', 'max:255', Rule::unique('tags', 'name')->ignore($args[0] ?? null)]
        ]);
    }
}
