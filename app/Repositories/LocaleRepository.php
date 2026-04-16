<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Locale;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class LocaleRepository extends BaseRepository
{
    private const LIST_VERSION_KEY = 'locales_list_version';

    private const LIST_CACHE_TTL_MINUTES = 30;

    protected function model(): string
    {
        return Locale::class;
    }

    public function getAll(int $perPage = 15): LengthAwarePaginator
    {
        $cacheKey = $this->buildListCacheKey(['per_page' => $perPage, 'page' => request()->get('page', 1)]);

        return Cache::remember($cacheKey, now()->addMinutes(self::LIST_CACHE_TTL_MINUTES), function () use ($perPage) {
            return $this->model->paginate($perPage);
        });
    }

    public function getById(int $id): Model
    {
        return $this->model->findOrFail($id);
    }

    public function getActiveLocales(): Collection
    {
        return $this->model->where('is_active', true)->get();
    }

    public function findByCode(string $code): ?Locale
    {
        return $this->model->where('code', $code)->first();
    }

    public static function bumpListVersion(): void
    {
        if (! Cache::has(self::LIST_VERSION_KEY)) {
            Cache::forever(self::LIST_VERSION_KEY, 1);
        }
        Cache::increment(self::LIST_VERSION_KEY);
    }

    private function buildListCacheKey(array $params): string
    {
        if (! Cache::has(self::LIST_VERSION_KEY)) {
            Cache::forever(self::LIST_VERSION_KEY, 1);
        }
        $version = Cache::get(self::LIST_VERSION_KEY);

        return 'locales_list_'.$version.'_'.md5(serialize($params));
    }
}
