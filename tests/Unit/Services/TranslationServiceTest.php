<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\TagTypeEnum;
use App\Models\Locale;
use App\Models\Translation;
use App\Repositories\LocaleRepository;
use App\Repositories\TranslationRepository;
use App\Services\TranslationService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class TranslationServiceTest extends TestCase
{
    private TranslationRepository&MockInterface $repository;

    private LocaleRepository&MockInterface $localeRepository;

    private TranslationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = Mockery::mock(TranslationRepository::class);
        $this->localeRepository = Mockery::mock(LocaleRepository::class);
        $this->service = new TranslationService($this->repository, $this->localeRepository);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_get_all_delegates_to_repository(): void
    {
        $paginator = Mockery::mock(LengthAwarePaginator::class);
        $this->repository->shouldReceive('getAll')->once()->andReturn($paginator);

        $this->assertSame($paginator, $this->service->getAll());
    }

    public function test_create_delegates_to_repository_and_invalidates_cache(): void
    {
        $locale = Mockery::mock(Locale::class);
        $locale->shouldReceive('getAttribute')->with('code')->andReturn('en');

        $model = Mockery::mock(Translation::class);
        $model->shouldReceive('getAttribute')->with('locale_id')->andReturn(1);

        $data = ['locale_id' => 1, 'translation_group_id' => 1, 'tag' => 'web', 'content' => 'Hello'];

        $this->repository->shouldReceive('create')->with($data)->once()->andReturn($model);
        $this->localeRepository->shouldReceive('getById')->with(1)->once()->andReturn($locale);

        Cache::shouldReceive('has')->with('translations_export_version_en')->once()->andReturn(true);
        Cache::shouldReceive('increment')
            ->with('translations_export_version_en')
            ->once();

        Cache::shouldReceive('has')->with('translations_list_version')->once()->andReturn(true);
        Cache::shouldReceive('increment')->with('translations_list_version')->once();

        $result = $this->service->create($data);
        $this->assertSame($model, $result);
    }

    public function test_update_invalidates_cache_for_affected_locale(): void
    {
        $locale = Mockery::mock(Locale::class);
        $locale->shouldReceive('getAttribute')->with('code')->andReturn('fr');

        $model = Mockery::mock(Translation::class);
        $model->shouldReceive('getAttribute')->with('locale_id')->andReturn(2);

        $this->repository->shouldReceive('update')->with(['content' => 'Bonjour'], 5)->once()->andReturn($model);
        $this->localeRepository->shouldReceive('getById')->with(2)->once()->andReturn($locale);

        Cache::shouldReceive('has')->with('translations_export_version_fr')->once()->andReturn(true);
        Cache::shouldReceive('increment')
            ->with('translations_export_version_fr')
            ->once();

        Cache::shouldReceive('has')->with('translations_list_version')->once()->andReturn(true);
        Cache::shouldReceive('increment')->with('translations_list_version')->once();

        $this->service->update(['content' => 'Bonjour'], 5);
    }

    public function test_delete_invalidates_cache_for_affected_locale(): void
    {
        $locale = Mockery::mock(Locale::class);
        $locale->shouldReceive('getAttribute')->with('code')->andReturn('es');

        $model = Mockery::mock(Translation::class);
        $model->shouldReceive('getAttribute')->with('locale_id')->andReturn(3);

        $this->repository->shouldReceive('getById')->with(7)->once()->andReturn($model);
        $this->repository->shouldReceive('delete')->with(7)->once()->andReturn($model);
        $this->localeRepository->shouldReceive('getById')->with(3)->once()->andReturn($locale);

        Cache::shouldReceive('has')->with('translations_export_version_es')->once()->andReturn(true);
        Cache::shouldReceive('increment')
            ->with('translations_export_version_es')
            ->once();

        Cache::shouldReceive('has')->with('translations_list_version')->once()->andReturn(true);
        Cache::shouldReceive('increment')->with('translations_list_version')->once();

        $this->service->delete(7);
    }

    public function test_search_delegates_filters_and_per_page_to_repository(): void
    {
        $filters = ['tag' => 'mobile', 'key' => 'auth'];
        $paginator = Mockery::mock(LengthAwarePaginator::class);

        $this->repository->shouldReceive('search')->with($filters, 25)->once()->andReturn($paginator);

        $this->assertSame($paginator, $this->service->search($filters, 25));
    }

    public function test_export_delegates_to_repository(): void
    {
        $data = ['auth.login' => 'Login'];
        $this->repository->shouldReceive('exportForLocale')->with('en')->once()->andReturn($data);

        $this->assertSame($data, $this->service->export('en'));
    }

    public function test_get_by_locale_delegates_to_repository(): void
    {
        $collection = Mockery::mock(Collection::class);
        $this->repository->shouldReceive('getByLocale')->with(1)->once()->andReturn($collection);

        $this->assertSame($collection, $this->service->getByLocale(1));
    }

    public function test_get_by_tag_delegates_to_repository(): void
    {
        $collection = Mockery::mock(Collection::class);
        $this->repository->shouldReceive('getByTag')->with(TagTypeEnum::WEB)->once()->andReturn($collection);

        $this->assertSame($collection, $this->service->getByTag(TagTypeEnum::WEB));
    }
}
