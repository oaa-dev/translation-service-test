<?php

declare(strict_types=1);

namespace Tests\Feature\API\V1;

use App\Models\Locale;
use App\Models\Translation;
use App\Models\TranslationGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Locale $locale;

    private TranslationGroup $group;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->locale = Locale::factory()->create(['code' => 'en', 'is_active' => true]);
        $this->group = TranslationGroup::factory()->create(['keys' => 'auth.login', 'tag' => 'web']);
    }

    private function actingAsUser(): static
    {
        return $this->actingAs($this->user, 'sanctum');
    }

    public function test_index_returns_paginated_translations(): void
    {
        foreach (range(1, 3) as $i) {
            $group = TranslationGroup::factory()->create(['keys' => "page.test_{$i}", 'tag' => 'web']);
            Translation::factory()->create([
                'locale_id' => $this->locale->id,
                'translation_group_id' => $group->id,
            ]);
        }

        $this->actingAsUser()
            ->getJson('/api/v1/translations')
            ->assertStatus(200)
            ->assertJsonStructure(['success', 'data', 'meta']);
    }

    public function test_index_without_auth_returns_401(): void
    {
        $this->getJson('/api/v1/translations')->assertStatus(401);
    }

    public function test_index_filters_by_tag(): void
    {
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'translation_group_id' => $this->group->id,
            'tag' => 'mobile',
        ]);

        $group2 = TranslationGroup::factory()->create(['keys' => 'nav.home', 'tag' => 'web']);
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'translation_group_id' => $group2->id,
            'tag' => 'desktop',
        ]);

        $response = $this->actingAsUser()
            ->getJson('/api/v1/translations?tag=mobile')
            ->assertStatus(200);

        foreach ($response->json('data') as $item) {
            $this->assertSame('mobile', $item['tag']);
        }
    }

    public function test_index_filters_by_key(): void
    {
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'translation_group_id' => $this->group->id, // keys = 'auth.login'
        ]);

        $response = $this->actingAsUser()
            ->getJson('/api/v1/translations?key=auth')
            ->assertStatus(200);

        $this->assertNotEmpty($response->json('data'));
    }

    public function test_index_filters_by_locale_id(): void
    {
        $locale2 = Locale::factory()->create(['code' => 'fr']);
        $group2 = TranslationGroup::factory()->create(['keys' => 'nav.home', 'tag' => 'web']);

        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'translation_group_id' => $this->group->id,
        ]);
        Translation::factory()->create([
            'locale_id' => $locale2->id,
            'translation_group_id' => $group2->id,
        ]);

        $response = $this->actingAsUser()
            ->getJson("/api/v1/translations?locale_id={$this->locale->id}")
            ->assertStatus(200);

        foreach ($response->json('data') as $item) {
            $this->assertSame($this->locale->id, $item['locale_id']);
        }
    }

    public function test_index_respects_per_page(): void
    {
        $groups = TranslationGroup::factory(5)->create();
        foreach ($groups as $group) {
            Translation::factory()->create([
                'locale_id' => $this->locale->id,
                'translation_group_id' => $group->id,
            ]);
        }

        $response = $this->actingAsUser()
            ->getJson('/api/v1/translations?per_page=2')
            ->assertStatus(200);

        $this->assertCount(2, $response->json('data'));
        $this->assertSame(2, $response->json('meta.per_page'));
    }

    public function test_index_per_page_over_100_returns_422(): void
    {
        $this->actingAsUser()
            ->getJson('/api/v1/translations?per_page=200')
            ->assertStatus(422);
    }

    public function test_store_creates_translation_and_returns_201(): void
    {
        $this->actingAsUser()
            ->postJson('/api/v1/translations', [
                'locale_id' => $this->locale->id,
                'translation_group_id' => $this->group->id,
                'tag' => 'web',
                'content' => 'Login',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.content', 'Login');

        $this->assertDatabaseHas('translations', ['content' => 'Login']);
    }

    public function test_store_with_invalid_locale_id_returns_422(): void
    {
        $this->actingAsUser()
            ->postJson('/api/v1/translations', [
                'locale_id' => 99999,
                'translation_group_id' => $this->group->id,
                'tag' => 'web',
                'content' => 'Login',
            ])
            ->assertStatus(422);
    }

    public function test_store_with_duplicate_locale_group_pair_returns_422(): void
    {
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'translation_group_id' => $this->group->id,
        ]);

        $this->actingAsUser()
            ->postJson('/api/v1/translations', [
                'locale_id' => $this->locale->id,
                'translation_group_id' => $this->group->id,
                'tag' => 'web',
                'content' => 'Duplicate',
            ])
            ->assertStatus(422);
    }

    public function test_show_returns_single_translation(): void
    {
        $translation = Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'translation_group_id' => $this->group->id,
        ]);

        $this->actingAsUser()
            ->getJson("/api/v1/translations/{$translation->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $translation->id);
    }

    public function test_show_nonexistent_returns_404(): void
    {
        $this->actingAsUser()
            ->getJson('/api/v1/translations/99999')
            ->assertStatus(404);
    }

    public function test_update_modifies_translation(): void
    {
        $translation = Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'translation_group_id' => $this->group->id,
            'content' => 'Old content',
        ]);

        $this->actingAsUser()
            ->putJson("/api/v1/translations/{$translation->id}", ['content' => 'New content'])
            ->assertStatus(200)
            ->assertJsonPath('data.content', 'New content');
    }

    public function test_destroy_deletes_translation(): void
    {
        $translation = Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'translation_group_id' => $this->group->id,
        ]);

        $this->actingAsUser()
            ->deleteJson("/api/v1/translations/{$translation->id}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('translations', ['id' => $translation->id]);
    }

    public function test_destroy_nonexistent_returns_404(): void
    {
        $this->actingAsUser()
            ->deleteJson('/api/v1/translations/99999')
            ->assertStatus(404);
    }

    public function test_index_eager_loads_group_and_locale_relations(): void
    {
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'translation_group_id' => $this->group->id,
        ]);

        $response = $this->actingAsUser()
            ->getJson('/api/v1/translations')
            ->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'locale' => ['id', 'code'],
                        'group' => ['id', 'keys'],
                    ],
                ],
            ]);

        $first = $response->json('data.0');
        $this->assertSame($this->locale->id, $first['locale']['id']);
        $this->assertSame($this->group->id, $first['group']['id']);
        $this->assertSame($this->group->keys, $first['group']['keys']);
    }

    public function test_index_filters_by_translation_group_id(): void
    {
        $group2 = TranslationGroup::factory()->create(['keys' => 'nav.home', 'tag' => 'web']);

        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'translation_group_id' => $this->group->id,
        ]);
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'translation_group_id' => $group2->id,
        ]);

        $response = $this->actingAsUser()
            ->getJson("/api/v1/translations?translation_group_id={$this->group->id}")
            ->assertStatus(200);

        $data = $response->json('data');
        $this->assertNotEmpty($data);
        foreach ($data as $item) {
            $this->assertSame($this->group->id, $item['translation_group_id']);
        }
    }

    public function test_index_filter_rejects_nonexistent_translation_group_id(): void
    {
        $this->actingAsUser()
            ->getJson('/api/v1/translations?translation_group_id=99999')
            ->assertStatus(422);
    }

    public function test_index_list_cache_is_invalidated_after_create(): void
    {
        Translation::factory()->create([
            'locale_id' => $this->locale->id,
            'translation_group_id' => $this->group->id,
            'content' => 'Original',
        ]);

        $firstCount = count(
            $this->actingAsUser()->getJson('/api/v1/translations')->json('data')
        );

        $group2 = TranslationGroup::factory()->create(['keys' => 'new.key', 'tag' => 'web']);
        $this->actingAsUser()
            ->postJson('/api/v1/translations', [
                'locale_id' => $this->locale->id,
                'translation_group_id' => $group2->id,
                'tag' => 'web',
                'content' => 'Fresh',
            ])
            ->assertStatus(201);

        $secondCount = count(
            $this->actingAsUser()->getJson('/api/v1/translations')->json('data')
        );

        $this->assertSame($firstCount + 1, $secondCount);
    }
}
