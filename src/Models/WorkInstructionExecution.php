<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Rimba\WorkPack\Enums\ExecutionStatus;

#[Unguarded]
#[Table(name: 'wp_work_instruction_executions')]
class WorkInstructionExecution extends Model
{
    protected function casts(): array
    {
        return ['status' => ExecutionStatus::class, 'started_at' => 'datetime', 'completed_at' => 'datetime', 'prerequisite_checks' => 'array', 'responses' => 'array'];
    }

    public function workInstruction(): BelongsTo
    {
        return $this->belongsTo(WorkInstruction::class);
    }
}
