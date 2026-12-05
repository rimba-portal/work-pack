<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Rimba\WorkPack\Enums\PrerequisiteCategory;
use Rimba\WorkPack\Models\Prerequisite;

/**
 * @extends Factory<Prerequisite>
 */
class PrerequisiteFactory extends Factory
{
    protected $model = Prerequisite::class;

    public function definition(): array
    {
        return ['code' => fake()->unique()->bothify('PRE-####'), 'category' => PrerequisiteCategory::Ppe, 'title' => fake()->sentence(3), 'is_blocking_default' => true];
    }
}
