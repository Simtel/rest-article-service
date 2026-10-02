<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Dto\ArticleFilterDto;
use App\Models\Article;
use Illuminate\Database\Eloquent\Collection;

interface ArticleRepositoryInterface
{
    /**
     * @param ArticleFilterDto $dto
     * @return Collection<int, Article>
     */
    public function findByFilter(ArticleFilterDto $dto): Collection;

    public function findWithTags(int $id): Article;

    /**
     * @param string $name
     * @param array<int, array{name: string}> $tags
     */
    public function createWithTags(string $name, array $tags = []): Article;

    /**
     * @param array<int, array{name: string}>|null $tags null = keep, [] = detach all
     */
    public function updateWithTags(int $id, string $name, ?array $tags = null): Article;

    public function delete(int $id): void;
}
