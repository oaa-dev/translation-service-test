<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TagTypeEnum;
use App\Models\Locale;
use App\Models\Translation;
use App\Models\TranslationGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Translation>
 */
class TranslationFactory extends Factory
{
    protected $model = Translation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'locale_id' => Locale::factory(),
            'translation_group_id' => TranslationGroup::factory(),
            'tag' => $this->faker->randomElement(TagTypeEnum::values()),
            'content' => $this->faker->sentence(),
            'is_active' => $this->faker->boolean(),
        ];
    }

    public function forLocale(string $code, int $localeId): static
    {
        $faker = match ($code) {
            'en' => \Faker\Factory::create('en_US'),
            'fr' => \Faker\Factory::create('fr_FR'),
            'es' => \Faker\Factory::create('es_ES'),
            default => \Faker\Factory::create(),
        };

        return $this->state(fn () => [
            'locale_id' => $localeId,
            'content' => $faker->sentence(),
        ]);
    }
}
