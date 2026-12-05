<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Rimba\WorkPack\Models\Prerequisite;

class PrerequisitePolicy
{
    private function allowed(Authenticatable $user): bool
    {
        return ! config('work-pack.enforce_permissions', true) || $user->can('work-pack.library.manage');
    }

    public function viewAny(Authenticatable $user): bool
    {
        return $this->allowed($user);
    }

    public function view(Authenticatable $user, Prerequisite $record): bool
    {
        return $this->allowed($user);
    }

    public function create(Authenticatable $user): bool
    {
        return $this->allowed($user);
    }

    public function update(Authenticatable $user, Prerequisite $record): bool
    {
        return $this->allowed($user);
    }

    public function delete(Authenticatable $user, Prerequisite $record): bool
    {
        return $this->allowed($user);
    }

    public function deleteAny(Authenticatable $user): bool
    {
        return $this->allowed($user);
    }
}
