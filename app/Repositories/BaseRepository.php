<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Services\Contracts\BaseRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

abstract class BaseRepository implements BaseRepositoryInterface
{
    protected Model $model;

    public function __construct()
    {
        $this->model = app($this->model());
    }

    /**
     * Return the fully-qualified class name of the Eloquent model.
     */
    abstract protected function model(): string;

    public function getAll(int $perPage = 15): LengthAwarePaginator
    {
        return $this->model->paginate($perPage);
    }

    public function getById(int $id): Model
    {
        return $this->model->findOrFail($id);
    }

    public function create(array $data): Model
    {
        return $this->model->create($data);
    }

    public function update(array $data, int $id): Model
    {
        $record = $this->getById($id);
        $record->update($data);

        return $record->fresh();
    }

    public function delete(int $id): Model
    {
        $record = $this->getById($id);
        $record->delete();

        return $record;
    }

    public function findWhere(array $conditions): Collection
    {
        return $this->model->where($conditions)->get();
    }

    public function findWhereFirst(array $conditions): ?Model
    {
        return $this->model->where($conditions)->first();
    }

    public function exists(int $id): bool
    {
        return $this->model->where('id', $id)->exists();
    }

    public function count(): int
    {
        return $this->model->count();
    }
}
