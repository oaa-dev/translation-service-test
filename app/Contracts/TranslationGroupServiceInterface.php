<?php

declare(strict_types=1);

namespace App\Services\Contracts;

use App\Enums\TagTypeEnum;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface TranslationGroupServiceInterface extends CrudInterface
{
    /**
     * Undocumented function
     */
    public function getActiveGroups(): Collection;

    /**
     * Undocumented function
     */
    public function findByKey(string $key): ?Model;

    /**
     * Undocumented function
     */
    public function getByTag(TagTypeEnum $tag): Collection;
}
