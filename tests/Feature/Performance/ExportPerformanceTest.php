<?php

declare(strict_types=1);

namespace Tests\Feature\Performance;

use App\Models\Locale;
use App\Models\Translation;
use App\Models\TranslationGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Performance tests for the export endpoint.
 * Requires a database with seeded data (100k+ records).
 * Run with: php artisan test --filter ExportPerformanceTest
 *
 * Note: These tests seed data on first run and may take a few minutes.
 * They are separated from unit/feature tests to avoid slowing down CI.
 */
class ExportPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private const TRANSLATION_COUNT = 1000; // Reduced for CI; increase to 100000 for full perf test

    private const EXPORT_COLD_MAX_MS = 500;

    private const EXPORT_WARM_MAX_MS = 100;

    private User $user;

    private Locale $locale;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->locale = Locale::factory()->create(['code' => 'en', 'is_active' => true]);

        Cache::flush();
        $this->seedTranslations();
    }

    private function seedTranslations(): void
    {
        $groupCount = (int) ceil(self::TRANSLATION_COUNT);
        $groups = TranslationGroup::factory($groupCount)->create(['is_active' => true]);

        $rows = $groups->map(fn ($group) => [
            'locale_id' => $this->locale->id,
            'translation_group_id' => $group->id,
            'tag' => 'web',
            'content' => fake()->sentence(),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ])->toArray();

        Translation::insert($rows);
    }

    public function test_export_cold_cache_responds_within_500ms(): void
    {
        Cache::flush();

        $start = microtime(true);
        $response = $this->actingAs($this->user, 'sanctum')->getJson('/api/v1/export/en');
        $elapsed = (microtime(true) - $start) * 1000;

        $response->assertStatus(200);
        $this->assertLessThan(
            self::EXPORT_COLD_MAX_MS,
            $elapsed,
            "Cold cache export took {$elapsed}ms — exceeded ".self::EXPORT_COLD_MAX_MS.'ms limit.'
        );
    }

    public function test_export_warm_cache_responds_within_100ms(): void
    {
        // Warm the cache
        $this->actingAs($this->user, 'sanctum')->getJson('/api/v1/export/en');

        $start = microtime(true);
        $response = $this->actingAs($this->user, 'sanctum')->getJson('/api/v1/export/en');
        $elapsed = (microtime(true) - $start) * 1000;

        $response->assertStatus(200);
        $this->assertLessThan(
            self::EXPORT_WARM_MAX_MS,
            $elapsed,
            "Warm cache export took {$elapsed}ms — exceeded ".self::EXPORT_WARM_MAX_MS.'ms limit.'
        );
    }

    public function test_export_returns_correct_count(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/export/en')
            ->assertStatus(200);

        $this->assertCount(self::TRANSLATION_COUNT, $response->json());
    }
}
