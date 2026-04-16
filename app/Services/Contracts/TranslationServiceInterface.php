<?php

declare(strict_types=1);

namespace App\Services\Contracts;

use App\Enums\TagTypeEnum;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface TranslationServiceInterface extends CrudInterface
{
    /**
     * Undocumented function
     */
    public function search(array $filters, int $perPage = 15): LengthAwarePaginator;

    /**
     * Undocumented function
     */
    public function export(string $localeCode): array;

    /**
     * Undocumented function
     */
    public function getByLocale(int $localeId): Collection;

    /**
     * Undocumented function
     */
    public function getByTag(TagTypeEnum $tag): Collection;
}
