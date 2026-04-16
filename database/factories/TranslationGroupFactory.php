<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TagTypeEnum;
use App\Models\TranslationGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TranslationGroup>
 */
class TranslationGroupFactory extends Factory
{
    protected $model = TranslationGroup::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'keys' => $this->faker->unique()->slug(),
            'tag' => $this->faker->randomElement(TagTypeEnum::cases()),
            'is_active' => $this->faker->boolean(),
        ];
    }
}
