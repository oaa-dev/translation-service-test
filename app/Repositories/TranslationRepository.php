<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\TagTypeEnum;
use App\Models\Translation;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TranslationRepository extends BaseRepository
{
    private const LIST_VERSION_KEY = 'translations_list_version';

    private const LIST_CACHE_TTL_MINUTES = 30;

    protected function model(): string
    {
        return Translation::class;
    }

    public function getAll(int $perPage = 15): LengthAwarePaginator
    {
        $cacheKey = $this->buildListCacheKey('all', ['per_page' => $perPage, 'page' => request()->get('page', 1)]);

        return Cache::remember($cacheKey, now()->addMinutes(self::LIST_CACHE_TTL_MINUTES), function () use ($perPage) {
            return $this->model->with(['group', 'locale'])->paginate($perPage);
        });
    }

    public function getById(int $id): Model
    {
        return $this->model->with(['group', 'locale'])->findOrFail($id);
    }

    public function getByLocale(int $localeId): Collection
    {
        return $this->model->with(['group', 'locale'])
            ->where('locale_id', $localeId)
            ->where('is_active', true)
            ->get();
    }

    public function getByGroup(int $translationGroupId): Collection
    {
        return $this->model->with(['group', 'locale'])
            ->where('translation_group_id', $translationGroupId)
            ->where('is_active', true)
            ->get();
    }

    public function getByTag(TagTypeEnum $tag): Collection
    {
        return $this->model->with(['group', 'locale'])
            ->where('tag', $tag)
            ->where('is_active', true)
            ->get();
    }

    public function findByLocaleAndGroup(int $localeId, int $translationGroupId): ?Translation
    {
        return $this->model
            ->where('locale_id', $localeId)
            ->where('translation_group_id', $translationGroupId)
            ->first();
    }

    /**
     * Search translations with optional filters.
     * Supports filtering by tag, group key (partial), content (full-text or LIKE),
     * locale_id, translation_group_id, and locale code.
     * Results are cached using a version-counter strategy; writes in TranslationService /
     * TranslationGroupService bump the version to invalidate.
     */
    public function search(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $cacheKey = $this->buildListCacheKey('search', [
            'filters' => $filters,
            'per_page' => $perPage,
            'page' => request()->get('page', 1),
        ]);

        return Cache::remember($cacheKey, now()->addMinutes(self::LIST_CACHE_TTL_MINUTES), function () use ($filters, $perPage) {
            $query = $this->model
                ->join('translation_groups', 'translations.translation_group_id', '=', 'translation_groups.id')
                ->join('locales', 'translations.locale_id', '=', 'locales.id')
                ->with(['group', 'locale'])
                ->select('translations.*');

            if (! empty($filters['tag'])) {
                $query->where('translations.tag', $filters['tag']);
            }

            if (! empty($filters['key'])) {
                $query->where('translation_groups.keys', 'LIKE', '%'.$filters['key'].'%');
            }

            if (! empty($filters['content'])) {
                // Use FULLTEXT index on MySQL; fall back to LIKE for SQLite (testing)
                if (DB::getDriverName() === 'mysql') {
                    $query->whereFullText('translations.content', $filters['content']);
                } else {
                    $query->where('translations.content', 'LIKE', '%'.$filters['content'].'%');
                }
            }

            if (! empty($filters['locale_id'])) {
                $query->where('translations.locale_id', (int) $filters['locale_id']);
            }

            if (! empty($filters['translation_group_id'])) {
                $query->where('translations.translation_group_id', (int) $filters['translation_group_id']);
            }

            if (! empty($filters['locale_code'])) {
                $query->where('locales.code', $filters['locale_code']);
            }

            return $query->paginate($perPage);
        });
    }

    /**
     * Export all active translations for a given locale as a flat key→content map.
     * Uses raw query builder (not Eloquent) to bypass model hydration overhead,
     * and caches the result using a version-counter strategy that works with
     * any cache driver (including file driver — no Redis required).
     */
    public function exportForLocale(string $localeCode): array
    {
        $versionKey = "translations_export_version_{$localeCode}";
        if (! Cache::has($versionKey)) {
            Cache::forever($versionKey, 1);
        }
        $version = Cache::get($versionKey);
        $cacheKey = "translations_export_{$localeCode}_{$version}";

        return Cache::remember($cacheKey, now()->addHours(24), function () use ($localeCode) {
            return DB::table('translations')
                ->join('translation_groups', 'translations.translation_group_id', '=', 'translation_groups.id')
                ->join('locales', 'translations.locale_id', '=', 'locales.id')
                ->where('locales.code', $localeCode)
                ->where('translations.is_active', true)
                ->where('translation_groups.is_active', true)
                ->select('translation_groups.keys', 'translations.content')
                ->orderBy('translation_groups.keys')
                ->get()
                ->pluck('content', 'keys')
                ->all();
        });
    }

    /**
     * Increment the list-cache version, invalidating all cached index/search responses.
     * Called by TranslationService and TranslationGroupService on writes.
     */
    public static function bumpListVersion(): void
    {
        if (! Cache::has(self::LIST_VERSION_KEY)) {
            Cache::forever(self::LIST_VERSION_KEY, 1);
        }
        Cache::increment(self::LIST_VERSION_KEY);
    }

    private function buildListCacheKey(string $scope, array $params): string
    {
        if (! Cache::has(self::LIST_VERSION_KEY)) {
            Cache::forever(self::LIST_VERSION_KEY, 1);
        }
        $version = Cache::get(self::LIST_VERSION_KEY);

        return 'translations_list_'.$scope.'_'.$version.'_'.md5(serialize($params));
    }
}
