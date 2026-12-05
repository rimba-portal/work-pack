<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Rimba\WorkPack\Database\Factories\ProcedureStepFactory;
use Rimba\WorkPack\Enums\StepInputType;
use Rimba\WorkPack\Enums\WorkFunction;

#[Unguarded]
#[Table(name: 'wp_procedure_steps')]
class ProcedureStep extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['work_function' => WorkFunction::class, 'input_type' => StepInputType::class, 'default_validation' => 'array'];
    }

    protected static function newFactory(): ProcedureStepFactory
    {
        return ProcedureStepFactory::new();
    }
}
