<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\TagTypeEnum;
use App\Models\Locale;
use App\Models\TranslationGroup;
use App\Repositories\LocaleRepository;
use App\Repositories\TranslationGroupRepository;
use App\Services\TranslationGroupService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class TranslationGroupServiceTest extends TestCase
{
    private TranslationGroupRepository&MockInterface $repository;

    private LocaleRepository&MockInterface $localeRepository;

    private TranslationGroupService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = Mockery::mock(TranslationGroupRepository::class);
        $this->localeRepository = Mockery::mock(LocaleRepository::class);
        $this->service = new TranslationGroupService($this->repository, $this->localeRepository);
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

    public function test_create_delegates_to_repository_and_invalidates_list_caches(): void
    {
        $data = ['keys' => 'auth.login', 'tag' => 'web'];
        $model = Mockery::mock(TranslationGroup::class);
        $this->repository->shouldReceive('create')->with($data)->once()->andReturn($model);

        Cache::shouldReceive('has')->with('translation_groups_list_version')->once()->andReturn(true);
        Cache::shouldReceive('increment')->with('translation_groups_list_version')->once();
        Cache::shouldReceive('has')->with('translations_list_version')->once()->andReturn(true);
        Cache::shouldReceive('increment')->with('translations_list_version')->once();

        $this->assertSame($model, $this->service->create($data));
    }

    public function test_update_without_key_change_does_not_invalidate_export_cache(): void
    {
        $data = ['is_active' => false];
        $model = Mockery::mock(TranslationGroup::class);
        $this->repository->shouldReceive('update')->with($data, 1)->once()->andReturn($model);

        // Group + translation list caches are always bumped on group update
        Cache::shouldReceive('has')->with('translation_groups_list_version')->once()->andReturn(true);
        Cache::shouldReceive('increment')->with('translation_groups_list_version')->once();
        Cache::shouldReceive('has')->with('translations_list_version')->once()->andReturn(true);
        Cache::shouldReceive('increment')->with('translations_list_version')->once();

        // But no export-version keys should be touched
        Cache::shouldReceive('increment')->with(Mockery::pattern('/^translations_export_version_/'))->never();

        $this->service->update($data, 1);
    }

    public function test_update_with_key_change_invalidates_all_locale_export_caches(): void
    {
        $data = ['keys' => 'new.key'];
        $model = Mockery::mock(TranslationGroup::class);
        $this->repository->shouldReceive('update')->with($data, 1)->once()->andReturn($model);

        $localeEn = Mockery::mock(Locale::class);
        $localeEn->shouldReceive('getAttribute')->with('code')->andReturn('en');
        $localeFr = Mockery::mock(Locale::class);
        $localeFr->shouldReceive('getAttribute')->with('code')->andReturn('fr');

        $this->localeRepository->shouldReceive('getActiveLocales')
            ->once()
            ->andReturn(new Collection([$localeEn, $localeFr]));

        Cache::shouldReceive('has')->with('translations_export_version_en')->once()->andReturn(true);
        Cache::shouldReceive('has')->with('translations_export_version_fr')->once()->andReturn(true);
        Cache::shouldReceive('increment')->with('translations_export_version_en')->once();
        Cache::shouldReceive('increment')->with('translations_export_version_fr')->once();

        Cache::shouldReceive('has')->with('translation_groups_list_version')->once()->andReturn(true);
        Cache::shouldReceive('increment')->with('translation_groups_list_version')->once();
        Cache::shouldReceive('has')->with('translations_list_version')->once()->andReturn(true);
        Cache::shouldReceive('increment')->with('translations_list_version')->once();

        $this->service->update($data, 1);
    }

    public function test_get_active_groups_delegates_to_repository(): void
    {
        $collection = new Collection;
        $this->repository->shouldReceive('getActiveGroups')->once()->andReturn($collection);

        $this->assertSame($collection, $this->service->getActiveGroups());
    }

    public function test_find_by_key_delegates_to_repository(): void
    {
        $model = Mockery::mock(TranslationGroup::class);
        $this->repository->shouldReceive('findByKey')->with('auth.login')->once()->andReturn($model);

        $this->assertSame($model, $this->service->findByKey('auth.login'));
    }

    public function test_get_by_tag_delegates_to_repository(): void
    {
        $collection = new Collection;
        $this->repository->shouldReceive('findWhere')
            ->with(['tag' => 'mobile', 'is_active' => true])
            ->once()
            ->andReturn($collection);

        $this->assertSame($collection, $this->service->getByTag(TagTypeEnum::MOBILE));
    }

    public function test_search_delegates_to_repository(): void
    {
        $filters = ['tag' => 'web'];
        $paginator = Mockery::mock(LengthAwarePaginator::class);
        $this->repository->shouldReceive('search')->with($filters, 15)->once()->andReturn($paginator);

        $this->assertSame($paginator, $this->service->search($filters));
    }
}
