<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Rimba\WorkPack\Enums\StepInputType;
use Rimba\WorkPack\Models\ProcedureStep;

/**
 * @extends Factory<ProcedureStep>
 */
class ProcedureStepFactory extends Factory
{
    protected $model = ProcedureStep::class;

    public function definition(): array
    {
        return ['code' => fake()->unique()->bothify('STEP-####'), 'action' => fake()->sentence(), 'input_type' => StepInputType::Checkbox];
    }
}
