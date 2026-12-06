<?php

use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\ImageEntry;
use Livewire\Livewire;
use Rimba\PictureDatabase\Models\Picture;
use Rimba\PictureDatabase\Support\PictureReference;
use Rimba\WorkPack\Enums\WorkInstructionStatus;
use Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource\Pages\CreateWorkInstruction;
use Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource\Pages\EditWorkInstruction;
use Rimba\WorkPack\Models\Prerequisite;
use Rimba\WorkPack\Models\ProcedureStep;
use Rimba\WorkPack\Models\WorkInstruction;
use Rimba\WorkPack\Services\SchemaCompiler;
use Rimba\WorkPack\Services\WorkInstructionService;
use Rimba\WorkPack\Tests\TestUser;

it('preserves selected library snapshots when master records change', function (): void {
    $prerequisite = Prerequisite::factory()->create(['title' => 'Wear protection']);
    $step = ProcedureStep::factory()->create(['action' => 'Inspect']);
    $schemaCompiler = app(SchemaCompiler::class);
    $instruction = WorkInstruction::factory()->create([
        'metadata' => ['prerequisites' => [$schemaCompiler->prerequisite($prerequisite)]],
        'form_schema' => $schemaCompiler->compile([['type' => 'library_step', 'data' => $schemaCompiler->procedureStep($step)]]),
    ]);
    $prerequisite->update(['title' => 'Changed']);
    $step->update(['action' => 'Changed']);
    expect($instruction->fresh()->metadata['prerequisites'][0]['title'])->toBe('Wear protection')
        ->and($instruction->fresh()->form_schema[0]['data']['action'])->toBe('Inspect');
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

it('selects a library picture in a procedure block and saves the reference', function (): void {
    config()->set('work-pack.enforce_permissions', false);
    $this->actingAs(TestUser::create(['name' => 'Author']));
    $picture = Picture::create(['category' => 'Safety', 'caption' => 'Wear gloves', 'image_url' => 'picture-database/gloves.png']);
    Livewire::test(CreateWorkInstruction::class)
        ->set('data.work_function', 'operations')->set('data.document_id', 'WI-IMAGE')
        ->set('data.version', '1.0')->set('data.title', 'Protect hands')
        ->set('data.form_schema', ['first' => ['type' => 'custom_step', 'data' => ['action' => 'Wear gloves', 'input_type' => 'checkbox']]])
        ->mountAction(TestAction::make('selectPicture')->schemaComponent('form_schema.first.data.visual_reference', 'form'))
        ->assertSchemaComponentExists('picture_id', checkComponentUsing: fn (Select $component): bool => array_key_exists($picture->getKey(), $component->getSearchResults('gloves'))
            && array_key_exists($picture->getKey(), $component->getSearchResults('Safety'))
            && ! array_key_exists($picture->getKey(), $component->getSearchResults('missing')))
        ->setActionData(['picture_id' => $picture->getKey()])
        ->assertSchemaComponentExists('preview', checkComponentUsing: fn (ImageEntry $component): bool => $component->getState() === $picture->image_url)
        ->callMountedAction()
        ->assertHasNoErrors()
        ->call('create')->assertHasNoErrors();
    $instruction = WorkInstruction::query()->where('document_id', 'WI-IMAGE')->firstOrFail();
    expect($instruction->form_schema[0]['data']['visual_reference'])->toBe(PictureReference::make($picture->image_url));
});
