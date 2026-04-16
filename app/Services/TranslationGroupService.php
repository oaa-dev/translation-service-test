<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TagTypeEnum;
use App\Repositories\LocaleRepository;
use App\Repositories\TranslationGroupRepository;
use App\Repositories\TranslationRepository;
use App\Services\Contracts\TranslationGroupServiceInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class TranslationGroupService implements TranslationGroupServiceInterface
{
    public function __construct(
        private readonly TranslationGroupRepository $repository,
        private readonly LocaleRepository $localeRepository,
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
        $group = $this->repository->create($data);
        TranslationGroupRepository::bumpListVersion();
        TranslationRepository::bumpListVersion();

        return $group;
    }

    public function update(array $data, int $id): Model
    {
        $group = $this->repository->update($data, $id);

        // If the group key changed, translations may appear under a new key in exports
        if (isset($data['keys'])) {
            $this->invalidateAllLocaleExportCaches();
        }

        // Any group change (keys, is_active, tag) alters group list + translation list responses
        TranslationGroupRepository::bumpListVersion();
        TranslationRepository::bumpListVersion();

        return $group;
    }

    public function delete(int $id): Model
    {
        $deleted = $this->repository->delete($id);
        TranslationGroupRepository::bumpListVersion();
        TranslationRepository::bumpListVersion();

        return $deleted;
    }

    public function getActiveGroups(): Collection
    {
        return $this->repository->getActiveGroups();
    }

    public function findByKey(string $key): ?Model
    {
        return $this->repository->findByKey($key);
    }

    public function getByTag(TagTypeEnum $tag): Collection
    {
        return $this->repository->findWhere(['tag' => $tag->value, 'is_active' => true]);
    }

    public function search(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->search($filters, $perPage);
    }

    /**
     * Invalidate export caches for all active locales.
     * Called when a group key changes, since it affects the export structure.
     */
    private function invalidateAllLocaleExportCaches(): void
    {
        $locales = $this->localeRepository->getActiveLocales();

        foreach ($locales as $locale) {
            $key = "translations_export_version_{$locale->code}";
            if (! Cache::has($key)) {
                Cache::forever($key, 1);
            }
            Cache::increment($key);
        }
    }
}
