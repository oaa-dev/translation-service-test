<?php

declare(strict_types=1);

namespace Tests\Feature\API\V1;

use App\Models\TranslationGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationGroupControllerTest extends TestCase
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

    public function test_index_returns_paginated_groups(): void
    {
        TranslationGroup::factory(3)->create();

        $this->actingAsUser()
            ->getJson('/api/v1/translation-groups')
            ->assertStatus(200)
            ->assertJsonStructure(['success', 'data', 'meta']);
    }

    public function test_index_without_auth_returns_401(): void
    {
        $this->getJson('/api/v1/translation-groups')->assertStatus(401);
    }

    public function test_index_filters_by_tag(): void
    {
        TranslationGroup::factory()->create(['tag' => 'web',    'keys' => 'web.key']);
        TranslationGroup::factory()->create(['tag' => 'mobile', 'keys' => 'mob.key']);

        $response = $this->actingAsUser()
            ->getJson('/api/v1/translation-groups?tag=web')
            ->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame('web.key', $data[0]['keys']);
    }

    public function test_index_filters_by_key(): void
    {
        TranslationGroup::factory()->create(['keys' => 'auth.login',  'tag' => 'web']);
        TranslationGroup::factory()->create(['keys' => 'nav.home',    'tag' => 'web']);

        $response = $this->actingAsUser()
            ->getJson('/api/v1/translation-groups?key=auth')
            ->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame('auth.login', $data[0]['keys']);
    }

    public function test_store_creates_group_and_returns_201(): void
    {
        $this->actingAsUser()
            ->postJson('/api/v1/translation-groups', [
                'keys' => 'errors.required',
                'tag' => 'web',
                'is_active' => true,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.keys', 'errors.required');

        $this->assertDatabaseHas('translation_groups', ['keys' => 'errors.required']);
    }

    public function test_store_with_duplicate_keys_returns_422(): void
    {
        TranslationGroup::factory()->create(['keys' => 'existing.key', 'tag' => 'web']);

        $this->actingAsUser()
            ->postJson('/api/v1/translation-groups', ['keys' => 'existing.key', 'tag' => 'web'])
            ->assertStatus(422);
    }

    public function test_store_with_invalid_tag_returns_422(): void
    {
        $this->actingAsUser()
            ->postJson('/api/v1/translation-groups', ['keys' => 'some.key', 'tag' => 'invalid'])
            ->assertStatus(422);
    }

    public function test_show_returns_single_group(): void
    {
        $group = TranslationGroup::factory()->create();

        $this->actingAsUser()
            ->getJson("/api/v1/translation-groups/{$group->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $group->id);
    }

    public function test_show_nonexistent_returns_404(): void
    {
        $this->actingAsUser()
            ->getJson('/api/v1/translation-groups/99999')
            ->assertStatus(404);
    }

    public function test_update_modifies_group(): void
    {
        $group = TranslationGroup::factory()->create(['keys' => 'old.key', 'tag' => 'web']);

        $this->actingAsUser()
            ->putJson("/api/v1/translation-groups/{$group->id}", ['keys' => 'new.key'])
            ->assertStatus(200)
            ->assertJsonPath('data.keys', 'new.key');
    }

    public function test_destroy_deletes_group(): void
    {
        $group = TranslationGroup::factory()->create();

        $this->actingAsUser()
            ->deleteJson("/api/v1/translation-groups/{$group->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('translation_groups', ['id' => $group->id]);
    }

    public function test_destroy_nonexistent_returns_404(): void
    {
        $this->actingAsUser()
            ->deleteJson('/api/v1/translation-groups/99999')
            ->assertStatus(404);
    }
}
