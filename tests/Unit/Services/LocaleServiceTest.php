<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Locale;
use App\Repositories\LocaleRepository;
use App\Services\LocaleService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class LocaleServiceTest extends TestCase
{
    private LocaleRepository&MockInterface $repository;

    private LocaleService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = Mockery::mock(LocaleRepository::class);
        $this->service = new LocaleService($this->repository);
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

    public function test_get_by_id_delegates_to_repository(): void
    {
        $model = Mockery::mock(Model::class);
        $this->repository->shouldReceive('getById')->with(1)->once()->andReturn($model);

        $this->assertSame($model, $this->service->getById(1));
    }

    public function test_create_delegates_to_repository_and_invalidates_list_cache(): void
    {
        $data = ['name' => 'English', 'code' => 'en'];
        $model = Mockery::mock(Model::class);
        $this->repository->shouldReceive('create')->with($data)->once()->andReturn($model);

        Cache::shouldReceive('has')->with('locales_list_version')->once()->andReturn(true);
        Cache::shouldReceive('increment')->with('locales_list_version')->once();

        $this->assertSame($model, $this->service->create($data));
    }

    public function test_update_delegates_to_repository_and_invalidates_list_cache(): void
    {
        $data = ['name' => 'Updated'];
        $model = Mockery::mock(Model::class);
        $this->repository->shouldReceive('update')->with($data, 1)->once()->andReturn($model);

        Cache::shouldReceive('has')->with('locales_list_version')->once()->andReturn(true);
        Cache::shouldReceive('increment')->with('locales_list_version')->once();

        $this->assertSame($model, $this->service->update($data, 1));
    }

    public function test_delete_delegates_to_repository_and_invalidates_list_cache(): void
    {
        $model = Mockery::mock(Model::class);
        $this->repository->shouldReceive('delete')->with(1)->once()->andReturn($model);

        Cache::shouldReceive('has')->with('locales_list_version')->once()->andReturn(true);
        Cache::shouldReceive('increment')->with('locales_list_version')->once();

        $this->assertSame($model, $this->service->delete(1));
    }

    public function test_get_active_locales_delegates_to_repository(): void
    {
        $collection = new Collection;
        $this->repository->shouldReceive('getActiveLocales')->once()->andReturn($collection);

        $this->assertSame($collection, $this->service->getActiveLocales());
    }

    public function test_get_by_code_delegates_to_repository(): void
    {
        $model = Mockery::mock(Locale::class);
        $this->repository->shouldReceive('findByCode')->with('en')->once()->andReturn($model);

        $this->assertSame($model, $this->service->getByCode('en'));
    }

    public function test_get_by_code_returns_null_when_not_found(): void
    {
        $this->repository->shouldReceive('findByCode')->with('xx')->once()->andReturn(null);

        $this->assertNull($this->service->getByCode('xx'));
    }
}
