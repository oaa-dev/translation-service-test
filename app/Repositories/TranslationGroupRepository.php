<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\TranslationGroup;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class TranslationGroupRepository extends BaseRepository
{
    private const LIST_VERSION_KEY = 'translation_groups_list_version';

    private const LIST_CACHE_TTL_MINUTES = 30;

    protected function model(): string
    {
        return TranslationGroup::class;
    }

    public function getAll(int $perPage = 15): LengthAwarePaginator
    {
        $cacheKey = $this->buildListCacheKey('all', ['per_page' => $perPage, 'page' => request()->get('page', 1)]);

        return Cache::remember($cacheKey, now()->addMinutes(self::LIST_CACHE_TTL_MINUTES), function () use ($perPage) {
            return $this->model->paginate($perPage);
        });
    }

    public function getActiveGroups(): Collection
    {
        return $this->model->where('is_active', true)->get();
    }

    public function findByKey(string $key): ?TranslationGroup
    {
        return $this->model->where('keys', $key)->first();
    }

    public function search(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $cacheKey = $this->buildListCacheKey('search', [
            'filters' => $filters,
            'per_page' => $perPage,
            'page' => request()->get('page', 1),
        ]);

        return Cache::remember($cacheKey, now()->addMinutes(self::LIST_CACHE_TTL_MINUTES), function () use ($filters, $perPage) {
            $query = $this->model->newQuery();

            if (! empty($filters['tag'])) {
                $query->where('tag', $filters['tag']);
            }

            if (! empty($filters['key'])) {
                $query->where('keys', 'LIKE', '%'.$filters['key'].'%');
            }

            return $query->paginate($perPage);
        });
    }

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

        return 'translation_groups_list_'.$scope.'_'.$version.'_'.md5(serialize($params));
    }
}
