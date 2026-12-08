<?php

use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Rimba\WorkPack\Enums\WorkInstructionStatus;
use Rimba\WorkPack\Http\UI\Team\Resources\PrerequisiteResource;
use Rimba\WorkPack\Http\UI\Team\Resources\ProcedureStepResource;
use Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource;
use Rimba\WorkPack\Models\Prerequisite;
use Rimba\WorkPack\Models\WorkInstruction;
use Rimba\WorkPack\Tests\TestUser;
use Spatie\Permission\Models\Permission;

it('registers its migrations with the host application', function (): void {
    $paths = array_map(realpath(...), app('migrator')->paths());
    expect($paths)->toContain(realpath(__DIR__.'/../../database/migrations'));
});

it('discovers the work-pack resources in the Team panel', function (): void {
    expect(Filament::getCurrentPanel()->getResources())
        ->toContain(PrerequisiteResource::class, ProcedureStepResource::class, WorkInstructionResource::class);
});

it('installs permissions idempotently and enforces the policies', function (): void {
    $this->artisan('work-pack:install-permissions')->assertSuccessful();
    $this->artisan('work-pack:install-permissions')->assertSuccessful();
    expect(Permission::query()->count())->toBe(6);
    $user = TestUser::create(['name' => 'Worker']);
    $published = WorkInstruction::factory()->create(['status' => WorkInstructionStatus::Published]);
    $draft = WorkInstruction::factory()->create();
    expect(Gate::forUser($user)->allows('execute', $published))->toBeFalse();
    $user->givePermissionTo('work-pack.wi.execute');
    expect(Gate::forUser($user)->allows('execute', $published))->toBeTrue()
        ->and(Gate::forUser($user)->allows('execute', $draft))->toBeFalse()
        ->and(Gate::forUser($user)->allows('create', Prerequisite::class))->toBeFalse();
    config()->set('work-pack.enforce_permissions', false);
    expect(Gate::forUser($user)->allows('create', Prerequisite::class))->toBeTrue()
        ->and(Gate::forUser($user)->allows('execute', $draft))->toBeFalse();
});
