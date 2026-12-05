<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Rimba\WorkPack\Enums\WorkFunction;
use Rimba\WorkPack\Enums\WorkInstructionStatus;
use Rimba\WorkPack\Models\WorkInstruction;

/**
 * @extends Factory<WorkInstruction>
 */
class WorkInstructionFactory extends Factory
{
    protected $model = WorkInstruction::class;

    public function definition(): array
    {
        return ['document_id' => fake()->unique()->bothify('WI-####'), 'version' => '1.0', 'title' => fake()->sentence(3), 'work_function' => WorkFunction::Operations, 'status' => WorkInstructionStatus::Draft, 'metadata' => [], 'form_schema' => []];
    }
}
