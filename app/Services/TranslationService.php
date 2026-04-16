<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TagTypeEnum;
use App\Models\Locale;
use App\Repositories\LocaleRepository;
use App\Repositories\TranslationRepository;
use App\Services\Contracts\TranslationServiceInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class TranslationService implements TranslationServiceInterface
{
    public function __construct(
        private readonly TranslationRepository $repository,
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
        $translation = $this->repository->create($data);
        $this->invalidateExportCache((int) $data['locale_id']);
        TranslationRepository::bumpListVersion();

        return $translation;
    }

    public function update(array $data, int $id): Model
    {
        $translation = $this->repository->update($data, $id);
        $this->invalidateExportCache($translation->locale_id);
        TranslationRepository::bumpListVersion();

        return $translation;
    }

    public function delete(int $id): Model
    {
        $translation = $this->repository->getById($id);
        $localeId = $translation->locale_id;
        $deleted = $this->repository->delete($id);
        $this->invalidateExportCache($localeId);
        TranslationRepository::bumpListVersion();

        return $deleted;
    }

    public function search(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->search($filters, $perPage);
    }

    public function export(string $localeCode): array
    {
        return $this->repository->exportForLocale($localeCode);
    }

    public function getByLocale(int $localeId): Collection
    {
        return $this->repository->getByLocale($localeId);
    }

    public function getByTag(TagTypeEnum $tag): Collection
    {
        return $this->repository->getByTag($tag);
    }

    /**
     * Invalidate the export cache for a specific locale using a version counter.
     * Old cached entries become unreachable and expire naturally (no Redis required).
     */
    private function invalidateExportCache(int $localeId): void
    {
        $locale = $this->localeRepository->getById($localeId);
        $key = "translations_export_version_{$locale->code}";
        if (! Cache::has($key)) {
            Cache::forever($key, 1);
        }
        Cache::increment($key);
    }
}
