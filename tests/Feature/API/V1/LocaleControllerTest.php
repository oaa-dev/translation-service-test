<?php

declare(strict_types=1);

namespace Tests\Feature\API\V1;

use App\Models\Locale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function actingAsUser(): static
    {
        return $this->actingAs($this->user, 'sanctum');
    }

    public function test_index_returns_paginated_locales(): void
    {
        Locale::factory(3)->create();

        $this->actingAsUser()
            ->getJson('/api/v1/locales')
            ->assertStatus(200)
            ->assertJsonStructure([
                'success', 'message',
                'data',
                'meta' => ['current_page', 'per_page', 'total', 'last_page'],
            ]);
    }

    public function test_index_without_auth_returns_401(): void
    {
        $this->getJson('/api/v1/locales')->assertStatus(401);
    }

    public function test_store_creates_locale_and_returns_201(): void
    {
        $this->actingAsUser()
            ->postJson('/api/v1/locales', [
                'name' => 'German',
                'code' => 'de',
                'is_active' => true,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.code', 'de')
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('locales', ['code' => 'de']);
    }

    public function test_store_with_duplicate_code_returns_422(): void
    {
        Locale::factory()->create(['code' => 'en']);

        $this->actingAsUser()
            ->postJson('/api/v1/locales', ['name' => 'English 2', 'code' => 'en'])
            ->assertStatus(422)
            ->assertJsonStructure(['errors']);
    }

    public function test_store_with_missing_name_returns_422(): void
    {
        $this->actingAsUser()
            ->postJson('/api/v1/locales', ['code' => 'it'])
            ->assertStatus(422);
    }

    public function test_show_returns_single_locale(): void
    {
        $locale = Locale::factory()->create();

        $this->actingAsUser()
            ->getJson("/api/v1/locales/{$locale->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $locale->id);
    }

    public function test_show_nonexistent_returns_404(): void
    {
        $this->actingAsUser()
            ->getJson('/api/v1/locales/99999')
            ->assertStatus(404);
    }

    public function test_update_modifies_locale(): void
    {
        $locale = Locale::factory()->create(['name' => 'Old Name']);

        $this->actingAsUser()
            ->putJson("/api/v1/locales/{$locale->id}", ['name' => 'New Name'])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'New Name');
    }

    public function test_update_nonexistent_returns_404(): void
    {
        $this->actingAsUser()
            ->putJson('/api/v1/locales/99999', ['name' => 'X'])
            ->assertStatus(404);
    }

    public function test_destroy_deletes_locale(): void
    {
        $locale = Locale::factory()->create();

        $this->actingAsUser()
            ->deleteJson("/api/v1/locales/{$locale->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('locales', ['id' => $locale->id]);
    }

    public function test_destroy_nonexistent_returns_404(): void
    {
        $this->actingAsUser()
            ->deleteJson('/api/v1/locales/99999')
            ->assertStatus(404);
    }
}
