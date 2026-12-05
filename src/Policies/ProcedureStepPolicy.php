<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Rimba\WorkPack\Models\ProcedureStep;

class ProcedureStepPolicy
{
    private function allowed(Authenticatable $user): bool
    {
        return ! config('work-pack.enforce_permissions', true) || $user->can('work-pack.library.manage');
    }

    public function viewAny(Authenticatable $user): bool
    {
        return $this->allowed($user);
    }

    public function view(Authenticatable $user, ProcedureStep $record): bool
    {
        return $this->allowed($user);
    }

    public function create(Authenticatable $user): bool
    {
        return $this->allowed($user);
    }

    public function update(Authenticatable $user, ProcedureStep $record): bool
    {
        return $this->allowed($user);
    }

    public function delete(Authenticatable $user, ProcedureStep $record): bool
    {
        return $this->allowed($user);
    }

    public function deleteAny(Authenticatable $user): bool
    {
        return $this->allowed($user);
    }
}
