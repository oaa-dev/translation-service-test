<?php

declare(strict_types=1);

namespace Tests\Feature\API\V1;

use App\Models\Locale;
use App\Models\Translation;
use App\Models\TranslationGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExportControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Locale $locale;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->locale = Locale::factory()->create(['code' => 'en', 'is_active' => true]);

        Cache::flush();
    }

    private function actingAsUser(): static
    {
        return $this->actingAs($this->user, 'sanctum');
    }

    public function test_export_returns_flat_json_structure(): void
    {
        $group = TranslationGroup::factory()->create(['keys' => 'auth.login', 'tag' => 'web', 'is_active' => true]);
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'translation_group_id' => $group->id,
            'content' => 'Login',
            'is_active' => true,
        ]);

        $response = $this->actingAsUser()
            ->getJson('/api/v1/export/en')
            ->assertStatus(200);

        $data = $response->json();
        $this->assertIsArray($data);
        $this->assertArrayHasKey('auth.login', $data);
        $this->assertSame('Login', $data['auth.login']);
    }

    public function test_export_has_no_data_wrapper(): void
    {
        $response = $this->actingAsUser()
            ->getJson('/api/v1/export/en')
            ->assertStatus(200);

        // Should NOT have 'success', 'data', 'meta' wrapper keys
        $this->assertArrayNotHasKey('success', $response->json());
        $this->assertArrayNotHasKey('data', $response->json());
    }

    public function test_export_returns_404_for_unknown_locale(): void
    {
        $this->actingAsUser()
            ->getJson('/api/v1/export/zz')
            ->assertStatus(404);
    }

    public function test_export_returns_404_for_inactive_locale(): void
    {
        Locale::factory()->create(['code' => 'de', 'is_active' => false]);

        $this->actingAsUser()
            ->getJson('/api/v1/export/de')
            ->assertStatus(404);
    }

    public function test_export_second_request_hits_cache(): void
    {
        $group = TranslationGroup::factory()->create(['keys' => 'nav.home', 'tag' => 'web', 'is_active' => true]);
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'translation_group_id' => $group->id,
            'content' => 'Home',
            'is_active' => true,
        ]);

        // First request — populates cache
        $this->actingAsUser()->getJson('/api/v1/export/en')->assertStatus(200);

        // Count DB queries on second request — should be 0 (all from cache)
        $queryCount = 0;
        DB::listen(function () use (&$queryCount) {
            $queryCount++;
        });

        $this->actingAsUser()->getJson('/api/v1/export/en')->assertStatus(200);

        // Only the locale lookup query runs (1 query), export data is from cache
        $this->assertLessThanOrEqual(2, $queryCount);
    }

    public function test_export_reflects_new_translation_after_creation(): void
    {
        $group = TranslationGroup::factory()->create(['keys' => 'footer.copyright', 'tag' => 'web', 'is_active' => true]);

        // Warm cache (empty)
        $this->actingAsUser()->getJson('/api/v1/export/en')->assertStatus(200);

        // Create translation via API (triggers cache invalidation)
        $this->actingAsUser()->postJson('/api/v1/translations', [
            'locale_id' => $this->locale->id,
            'translation_group_id' => $group->id,
            'tag' => 'web',
            'content' => '© 2026',
        ]);

        // Export should now include the new translation
        $data = $this->actingAsUser()->getJson('/api/v1/export/en')->assertStatus(200)->json();
        $this->assertSame('© 2026', $data['footer.copyright']);
    }

    public function test_export_only_returns_active_translations(): void
    {
        $group1 = TranslationGroup::factory()->create(['keys' => 'active.key',   'tag' => 'web', 'is_active' => true]);
        $group2 = TranslationGroup::factory()->create(['keys' => 'inactive.key', 'tag' => 'web', 'is_active' => true]);

        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'translation_group_id' => $group1->id,
            'content' => 'Visible',
            'is_active' => true,
        ]);
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'translation_group_id' => $group2->id,
            'content' => 'Hidden',
            'is_active' => false,
        ]);

        $data = $this->actingAsUser()
            ->getJson('/api/v1/export/en')
            ->json();

        $this->assertArrayHasKey('active.key', $data);
        $this->assertArrayNotHasKey('inactive.key', $data);
    }
}
