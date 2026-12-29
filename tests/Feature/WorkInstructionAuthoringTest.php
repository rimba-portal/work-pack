<?php

use Livewire\Livewire;
use Rimba\MediaLibrary\Models\Media;
use Rimba\WorkPack\Enums\WorkInstructionStatus;
use Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource\Pages\CreateWorkInstruction;
use Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource\Pages\EditWorkInstruction;
use Rimba\WorkPack\Models\Prerequisite;
use Rimba\WorkPack\Models\ProcedureStep;
use Rimba\WorkPack\Models\WorkInstruction;
use Rimba\WorkPack\Services\SchemaCompiler;
use Rimba\WorkPack\Services\WorkInstructionService;
use Rimba\WorkPack\Tests\TestUser;

it('preserves selected library snapshots including media UUIDs when master records change', function (): void {
    $media = Media::query()->create([
        'caption' => 'Safety', 'disk' => 'public', 'path' => 'media/safety.png', 'mime_type' => 'image/png',
    ]);
    $prerequisite = Prerequisite::factory()->create(['title' => 'Wear protection', 'media_id' => $media->getKey()]);
    $step = ProcedureStep::factory()->create(['action' => 'Inspect', 'media_id' => $media->getKey()]);
    $schemaCompiler = app(SchemaCompiler::class);
    $instruction = WorkInstruction::factory()->create([
        'metadata' => ['prerequisites' => [$schemaCompiler->prerequisite($prerequisite)]],
        'form_schema' => $schemaCompiler->compile([['type' => 'library_step', 'data' => $schemaCompiler->procedureStep($step)]]),
    ]);
    $prerequisite->update(['title' => 'Changed', 'media_id' => null]);
    $step->update(['action' => 'Changed', 'media_id' => null]);
    expect($instruction->fresh()->metadata['prerequisites'][0]['title'])->toBe('Wear protection')
        ->and($instruction->fresh()->metadata['prerequisites'][0]['media_id'])->toBe($media->getKey())
        ->and($instruction->fresh()->form_schema[0]['data']['action'])->toBe('Inspect')
        ->and($instruction->fresh()->form_schema[0]['data']['media_id'])->toBe($media->getKey());
});

it('keeps published instructions unchanged when creating a revision', function (): void {
    config()->set('work-pack.enforce_permissions', false);
    $user = TestUser::create(['name' => 'Author']);
    $this->actingAs($user);
    $original = WorkInstruction::factory()->create(['status' => WorkInstructionStatus::Published, 'version' => '1.0']);
    $workInstruction = app(WorkInstructionService::class)->revise($original);
    expect($workInstruction->version)->toBe('1.1')->and($workInstruction->status)->toBe(WorkInstructionStatus::Draft)
        ->and($original->fresh()->version)->toBe('1.0');
    expect(fn () => $original->update(['title' => 'Changed']))->toThrow(LogicException::class);
});

it('creates an instruction through the authoring form', function (): void {
    config()->set('work-pack.enforce_permissions', false);
    $this->actingAs(TestUser::create(['name' => 'Author']));
    Livewire::test(CreateWorkInstruction::class)
        ->set('data.work_function', 'operations')
        ->set('data.document_id', 'WI-001')
        ->set('data.version', '1.0')
        ->set('data.title', 'Inspect equipment')
        ->call('create')
        ->assertHasNoErrors();
    expect(WorkInstruction::query()->where('document_id', 'WI-001')->firstOrFail()->status)->toBe(WorkInstructionStatus::Draft);
});

it('rejects duplicate document versions in the authoring form', function (): void {
    config()->set('work-pack.enforce_permissions', false);
    $this->actingAs(TestUser::create(['name' => 'Author']));
    WorkInstruction::factory()->create(['document_id' => 'WI-001', 'version' => '1.0']);
    Livewire::test(CreateWorkInstruction::class)
        ->set('data.work_function', 'operations')->set('data.document_id', 'WI-001')
        ->set('data.version', '1.0')->set('data.title', 'Duplicate')
        ->call('create')->assertHasErrors(['data.version' => 'unique']);
});

it('snapshots selected library entries in the authoring form', function (): void {
    config()->set('work-pack.enforce_permissions', false);
    $this->actingAs(TestUser::create(['name' => 'Author']));
    $prerequisite = Prerequisite::factory()->create(['title' => 'Wear protection']);
    $step = ProcedureStep::factory()->create(['action' => 'Inspect equipment']);
    $page = Livewire::test(CreateWorkInstruction::class)
        ->set('data.work_function', 'operations')
        ->set('data.document_id', 'WI-002')
        ->set('data.version', '1.0')
        ->set('data.title', 'Inspection')
        ->set('data.metadata.prerequisites', ['first' => []])
        ->set('data.metadata.prerequisites.first.prerequisite_id', $prerequisite->getKey())
        ->set('data.form_schema', ['first' => ['type' => 'library_step', 'data' => []]])
        ->set('data.form_schema.first.data.procedure_step_id', $step->getKey())
        ->call('create')
        ->assertHasNoErrors();
    $workInstruction = WorkInstruction::query()->where('document_id', 'WI-002')->firstOrFail();
    expect($workInstruction->metadata['prerequisites'][0]['title'])->toBe('Wear protection')
        ->and($workInstruction->form_schema[0]['data']['action'])->toBe('Inspect equipment');
});

it('publishes the current form data and refuses subsequent edits', function (): void {
    config()->set('work-pack.enforce_permissions', false);
    $this->actingAs(TestUser::create(['name' => 'Author']));
    $instruction = WorkInstruction::factory()->create(['title' => 'Original']);
    Livewire::test(EditWorkInstruction::class, ['record' => $instruction->getKey()])
        ->set('data.title', 'Updated')
        ->callAction('publish')
        ->assertHasNoErrors();
    expect($instruction->fresh()->title)->toBe('Updated')
        ->and($instruction->fresh()->status)->toBe(WorkInstructionStatus::Published);
    Livewire::test(EditWorkInstruction::class, ['record' => $instruction->getKey()])->assertForbidden();
});

it('creates library entries inline and snapshots them', function (): void {
    config()->set('work-pack.enforce_permissions', false);
    $this->actingAs(TestUser::create(['name' => 'Author']));
    $testable = Livewire::test(CreateWorkInstruction::class)
        ->set('data.metadata.prerequisites', ['first' => []])
        ->set('data.form_schema', ['first' => ['type' => 'library_step', 'data' => []]]);
    $testable->callAction(TestAction::make('createOption')->schemaComponent('metadata.prerequisites.first.prerequisite_id', 'form'), [
        'code' => 'P-NEW', 'title' => 'Protection', 'category' => 'ppe', 'is_blocking_default' => true,
    ])->assertHasNoErrors();
    $testable->callAction(TestAction::make('createOption')->schemaComponent('form_schema.first.data.procedure_step_id', 'form'), [
        'code' => 'S-NEW', 'action' => 'Inspect', 'input_type' => 'checkbox',
    ])->assertHasNoErrors();
    $testable->set('data.work_function', 'operations')->set('data.document_id', 'WI-003')
        ->set('data.version', '1.0')->set('data.title', 'Inline')
        ->call('create')->assertHasNoErrors();
    $workInstruction = WorkInstruction::query()->where('document_id', 'WI-003')->firstOrFail();
    expect($workInstruction->metadata['prerequisites'][0]['title'])->toBe('Protection')
        ->and($workInstruction->form_schema[0]['data']['action'])->toBe('Inspect');
});

it('selects a Media Library image in a procedure block and stores its UUID', function (): void {
    config()->set('work-pack.enforce_permissions', false);
    $this->actingAs(TestUser::create(['name' => 'Author']));
    $media = Media::query()->create([
        'caption' => 'Wear gloves', 'disk' => 'public', 'path' => 'media/gloves.png', 'mime_type' => 'image/png',
    ]);
    Livewire::test(CreateWorkInstruction::class)
        ->set('data.work_function', 'operations')->set('data.document_id', 'WI-IMAGE')
        ->set('data.version', '1.0')->set('data.title', 'Protect hands')
        ->set('data.form_schema', ['first' => ['type' => 'custom_step', 'data' => [
            'action' => 'Wear gloves', 'input_type' => 'checkbox', 'media_id' => $media->getKey(),
        ]]])
        ->call('create')->assertHasNoErrors();
    $instruction = WorkInstruction::query()->where('document_id', 'WI-IMAGE')->firstOrFail();
    expect($instruction->form_schema[0]['data']['media_id'])->toBe($media->getKey());
});

it('supports video references with a valid media UUID', function (): void {
    config()->set('work-pack.enforce_permissions', false);
    $this->actingAs(TestUser::create(['name' => 'Author']));
    $media = Media::query()->create([
        'caption' => 'Safe start-up', 'disk' => 'public', 'path' => 'media/start.mp4', 'mime_type' => 'video/mp4',
    ]);
    Livewire::test(CreateWorkInstruction::class)
        ->set('data.work_function', 'operations')->set('data.document_id', 'WI-VIDEO')
        ->set('data.version', '1.0')->set('data.title', 'Start-up')
        ->set('data.form_schema', ['first' => ['type' => 'custom_step', 'data' => [
            'action' => 'Watch demonstration', 'input_type' => 'checkbox', 'media_id' => $media->getKey(),
        ]]])
        ->call('create')->assertHasNoErrors();
    expect(WorkInstruction::query()->where('document_id', 'WI-VIDEO')->firstOrFail()
        ->form_schema[0]['data']['media_id'])->toBe($media->getKey());
});

it('rejects an arbitrary file path instead of a valid media ID', function (): void {
    config()->set('work-pack.enforce_permissions', false);
    $this->actingAs(TestUser::create(['name' => 'Author']));
    Livewire::test(CreateWorkInstruction::class)
        ->set('data.work_function', 'operations')->set('data.document_id', 'WI-INVALID')
        ->set('data.version', '1.0')->set('data.title', 'Invalid media')
        ->set('data.form_schema', ['first' => ['type' => 'custom_step', 'data' => [
            'action' => 'Inspect', 'input_type' => 'checkbox', 'media_id' => 'some/path.png',
        ]]])
        ->call('create')->assertHasErrors();
    expect(WorkInstruction::query()->where('document_id', 'WI-INVALID')->exists())->toBeFalse();
});
