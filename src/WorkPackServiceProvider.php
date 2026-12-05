<?php

declare(strict_types=1);

namespace Rimba\WorkPack;

use Illuminate\Support\Facades\Gate;
use Rimba\Base\Services\BitesServiceProvider;
use Rimba\WorkPack\Commands\InstallPermissionsCommand;
use Rimba\WorkPack\Models\Prerequisite;
use Rimba\WorkPack\Models\ProcedureStep;
use Rimba\WorkPack\Models\WorkInstruction;
use Rimba\WorkPack\Policies\PrerequisitePolicy;
use Rimba\WorkPack\Policies\ProcedureStepPolicy;
use Rimba\WorkPack\Policies\WorkInstructionPolicy;

class WorkPackServiceProvider extends BitesServiceProvider
{
    protected string $configFile = '';

    protected string $viewsPath = __DIR__.'/../resources/views';

    protected string $iconsPath = '';

    protected function registerPackage(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/work-pack.php', 'work-pack');
    }

    protected function bootPackage(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([InstallPermissionsCommand::class]);
        }

        Gate::policy(WorkInstruction::class, WorkInstructionPolicy::class);
        Gate::policy(Prerequisite::class, PrerequisitePolicy::class);
        Gate::policy(ProcedureStep::class, ProcedureStepPolicy::class);
    }
}
