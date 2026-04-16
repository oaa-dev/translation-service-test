<?php

declare(strict_types=1);

namespace App\Services\Contracts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

interface CrudInterface
{
    /**
     * Undocumented function
     */
    public function getAll(int $perPage = 15): LengthAwarePaginator;

    /**
     * Undocumented function
     */
    public function getById(int $id): Model;

    /**
     * Undocumented function
     */
    public function create(array $data): Model;

    /**
     * Undocumented function
     */
    public function update(array $data, int $id): Model;

    /**
     * Undocumented function
     */
    public function delete(int $id): Model;
}
