<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;
use Rimba\WorkPack\Database\Factories\WorkInstructionFactory;
use Rimba\WorkPack\Enums\WorkFunction;
use Rimba\WorkPack\Enums\WorkInstructionStatus;

#[Unguarded]
#[Table(name: 'wp_work_instructions')]
class WorkInstruction extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['work_function' => WorkFunction::class, 'status' => WorkInstructionStatus::class, 'effective_date' => 'date', 'metadata' => 'array', 'form_schema' => 'array'];
    }

    protected static function booted(): void
    {
        static::updating(function (self $instruction): void {
            if ($instruction->getRawOriginal('status') === WorkInstructionStatus::Published->value) {
                throw new LogicException('Published instructions are immutable. Create a new revision.');
            }
        });
        static::deleting(function (self $instruction): void {
            if ($instruction->status === WorkInstructionStatus::Published) {
                throw new LogicException('Published instructions cannot be deleted.');
            }
        });
    }

    public function executions(): HasMany
    {
        return $this->hasMany(WorkInstructionExecution::class);
    }

    protected static function newFactory(): WorkInstructionFactory
    {
        return WorkInstructionFactory::new();
    }
}
