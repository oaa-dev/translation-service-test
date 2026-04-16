<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\LocaleRepository;
use App\Services\Contracts\LocaleServiceInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

class LocaleService implements LocaleServiceInterface
{
    public function __construct(
        private readonly LocaleRepository $repository,
    ) {}

    public function getAll(int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->getAll($perPage);
    }

    public function getById(int $id): Model
    {
        return $this->repository->getById($id);
    }

    public function create(array $data): Model
    {
        $locale = $this->repository->create($data);
        LocaleRepository::bumpListVersion();

        return $locale;
    }

    public function update(array $data, int $id): Model
    {
        $locale = $this->repository->update($data, $id);
        LocaleRepository::bumpListVersion();

        return $locale;
    }

    public function delete(int $id): Model
    {
        $locale = $this->repository->delete($id);
        LocaleRepository::bumpListVersion();

        return $locale;
    }

    public function getActiveLocales(): Collection
    {
        return $this->repository->getActiveLocales();
    }

    public function getByCode(string $code): ?Model
    {
        return $this->repository->findByCode($code);
    }
}
