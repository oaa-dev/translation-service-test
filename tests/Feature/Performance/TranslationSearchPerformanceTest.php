<?php

declare(strict_types=1);

namespace Tests\Feature\Performance;

use App\Models\Locale;
use App\Models\Translation;
use App\Models\TranslationGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Performance tests for the search endpoint.
 * Run with: php artisan test --filter TranslationSearchPerformanceTest
 */
class TranslationSearchPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private const RECORD_COUNT = 500; // Use a modest count for CI

    private const SEARCH_MAX_MS = 200;

    private User $user;

    private Locale $locale;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->locale = Locale::factory()->create(['code' => 'en', 'is_active' => true]);

        $this->seedTranslations();
    }

    private function seedTranslations(): void
    {
        $groups = TranslationGroup::factory(self::RECORD_COUNT)->create();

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

    public function test_search_by_tag_responds_within_200ms(): void
    {
        $start = microtime(true);
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/translations?tag=web');
        $elapsed = (microtime(true) - $start) * 1000;

        $response->assertStatus(200);
        $this->assertLessThan(
            self::SEARCH_MAX_MS,
            $elapsed,
            "Search by tag took {$elapsed}ms — exceeded ".self::SEARCH_MAX_MS.'ms limit.'
        );
    }

    public function test_list_all_responds_within_200ms(): void
    {
        $start = microtime(true);
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/translations');
        $elapsed = (microtime(true) - $start) * 1000;

        $response->assertStatus(200);
        $this->assertLessThan(
            self::SEARCH_MAX_MS,
            $elapsed,
            "List all translations took {$elapsed}ms — exceeded ".self::SEARCH_MAX_MS.'ms limit.'
        );
    }

    public function test_search_by_locale_responds_within_200ms(): void
    {
        $start = microtime(true);
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/v1/translations?locale_id={$this->locale->id}");
        $elapsed = (microtime(true) - $start) * 1000;

        $response->assertStatus(200);
        $this->assertLessThan(
            self::SEARCH_MAX_MS,
            $elapsed,
            "Search by locale took {$elapsed}ms — exceeded ".self::SEARCH_MAX_MS.'ms limit.'
        );
    }
}
