<?php

declare(strict_types=1);

namespace App\Services\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface BaseRepositoryInterface extends CrudInterface
{
    /**
     * Find all records matching the given conditions.
     *
     * @param  array<string, mixed>  $conditions
     */
    public function findWhere(array $conditions): Collection;

    /**
     * Find the first record matching the given conditions.
     *
     * @param  array<string, mixed>  $conditions
     */
    public function findWhereFirst(array $conditions): ?Model;

    /**
     * Determine whether a record with the given ID exists.
     */
    public function exists(int $id): bool;

    /**
     * Return the total number of records.
     */
    public function count(): int;
}
