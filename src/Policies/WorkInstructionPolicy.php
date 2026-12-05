<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Rimba\WorkPack\Enums\WorkInstructionStatus;
use Rimba\WorkPack\Models\WorkInstruction;

class WorkInstructionPolicy
{
    private function allowed(Authenticatable $user, string $ability): bool
    {
        return ! config('work-pack.enforce_permissions', true) || $user->can("work-pack.wi.{$ability}");
    }

    public function viewAny(Authenticatable $user): bool
    {
        return $this->allowed($user, 'view');
    }

    public function view(Authenticatable $user, WorkInstruction $record): bool
    {
        return $this->allowed($user, 'view');
    }

    public function create(Authenticatable $user): bool
    {
        return $this->allowed($user, 'create');
    }

    public function update(Authenticatable $user, WorkInstruction $record): bool
    {
        return $record->status !== WorkInstructionStatus::Published && $this->allowed($user, 'update');
    }

    public function delete(Authenticatable $user, WorkInstruction $record): bool
    {
        return $record->status === WorkInstructionStatus::Draft && $this->allowed($user, 'update');
    }

    public function publish(Authenticatable $user, WorkInstruction $record): bool
    {
        return $record->status !== WorkInstructionStatus::Published && $record->status !== WorkInstructionStatus::Archived && $this->allowed($user, 'publish');
    }

    public function execute(Authenticatable $user, WorkInstruction $record): bool
    {
        return $record->status === WorkInstructionStatus::Published && $this->allowed($user, 'execute');
    }
}
