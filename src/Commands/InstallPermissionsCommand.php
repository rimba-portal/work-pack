<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;

#[Description('Install work-pack permissions')]
#[Signature('work-pack:install-permissions {--guard= : Permission guard name}')]
class InstallPermissionsCommand extends Command
{
    public function handle(): int
    {
        $guard = $this->option('guard') ?: config('auth.defaults.guard');
        foreach (['view', 'create', 'update', 'publish', 'execute'] as $ability) {
            Permission::findOrCreate("work-pack.wi.{$ability}", $guard);
        }

        Permission::findOrCreate('work-pack.library.manage', $guard);
        $this->info('Work-pack permissions installed.');

        return self::SUCCESS;
    }
}
