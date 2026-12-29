<?php

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Rimba\MediaLibrary\Models\Media;
use Rimba\WorkPack\Enums\WorkInstructionStatus;
use Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource\Pages\ExecuteWorkInstruction;
use Rimba\WorkPack\Models\WorkInstruction;
use Rimba\WorkPack\Services\WorkInstructionService;
use Rimba\WorkPack\Tests\TestUser;

it('enforces blocking prerequisites and measurement tolerances before recording execution', function (): void {
    config()->set('work-pack.enforce_permissions', false);
    $user = TestUser::create(['name' => 'Worker']);
    $instruction = WorkInstruction::factory()->create([
        'status' => WorkInstructionStatus::Published,
        'metadata' => ['prerequisites' => [['title' => 'Safety', 'is_blocking' => true]]],
        'form_schema' => [['type' => 'custom_step', 'data' => ['block_id' => 'step-1', 'input_type' => 'measurement', 'action' => 'Measure', 'validation' => ['min' => 5, 'max' => 10]]]],
    ]);
    $workInstructionService = app(WorkInstructionService::class);
    $data = ['prerequisite_checks' => [true], 'responses' => ['step-1' => 7], 'result' => 'passed', 'digital_signoff' => true];
    expect(fn () => $workInstructionService->complete($instruction, $user, array_replace($data, ['prerequisite_checks' => [false]]), now()))->toThrow(ValidationException::class);
    expect(fn () => $workInstructionService->complete($instruction, $user, array_replace($data, ['responses' => ['step-1' => 11]]), now()))->toThrow(ValidationException::class);
    expect(fn () => $workInstructionService->complete($instruction, $user, array_replace($data, ['digital_signoff' => false]), now()))->toThrow(ValidationException::class);

    $execution = $workInstructionService->complete($instruction, $user, $data, now());
    expect($execution->work_instruction_version)->toBe('1.0')->and($execution->responses['step-1'])->toBe(7)
        ->and($instruction->executions()->count())->toBe(1);
});

it('renders and submits the execution wizard for a published instruction', function (): void {
    config()->set('work-pack.enforce_permissions', false);
    $user = TestUser::create(['name' => 'Worker']);
    $this->actingAs($user);
    $instruction = WorkInstruction::factory()->create([
        'status' => WorkInstructionStatus::Published,
        'metadata' => ['prerequisites' => [['title' => 'Check safety', 'is_blocking' => true]]],
        'form_schema' => [['type' => 'custom_step', 'data' => ['block_id' => 'step-1', 'input_type' => 'text_input', 'action' => 'Record reading']]],
    ]);
    Livewire::test(ExecuteWorkInstruction::class, ['record' => $instruction->getKey()])
        ->assertSee('Check safety')
        ->assertSee('Record reading')
        ->set('data.prerequisite_checks.0', true)
        ->set('data.responses.step-1', 'Done')
        ->set('data.result', 'passed')
        ->set('data.digital_signoff', true)
        ->call('submit')
        ->assertHasNoErrors();
    expect($instruction->executions()->count())->toBe(1);
});

it('denies access to the execution page without execute permission', function (): void {
    $this->actingAs(TestUser::create(['name' => 'Worker']));
    $instruction = WorkInstruction::factory()->create(['status' => WorkInstructionStatus::Published]);
    Livewire::test(ExecuteWorkInstruction::class, ['record' => $instruction->getKey()])->assertForbidden();
    expect($instruction->executions()->count())->toBe(0);
});

it('renders Media Library images and videos during execution', function (): void {
    config()->set('work-pack.enforce_permissions', false);
    Storage::fake('media');
    Storage::disk('media')->put('media/safety.png', 'image');
    Storage::disk('media')->put('media/training.mp4', 'video');
    $image = Media::query()->create([
        'caption' => 'Safety', 'disk' => 'media', 'path' => 'media/safety.png', 'mime_type' => 'image/png',
    ]);
    $video = Media::query()->create([
        'caption' => 'Training', 'disk' => 'media', 'path' => 'media/training.mp4', 'mime_type' => 'video/mp4',
    ]);
    $this->actingAs(TestUser::create(['name' => 'Worker']));
    $instruction = WorkInstruction::factory()->create([
        'status' => WorkInstructionStatus::Published,
        'metadata' => ['prerequisites' => [[
            'title' => 'Safety', 'is_blocking' => false, 'media_id' => $image->getKey(),
        ]]],
        'form_schema' => [['type' => 'custom_step', 'data' => [
            'block_id' => 'step-1', 'input_type' => 'checkbox', 'action' => 'Watch',
            'media_id' => $video->getKey(),
        ]]],
    ]);
    Livewire::test(ExecuteWorkInstruction::class, ['record' => $instruction->getKey()])
        ->assertSee($image->url, false)
        ->assertSee($video->url, false)
        ->assertSee('Safety')
        ->assertSee('Training');
});

it('does not render deleted or unauthorized media as an unvalidated file path', function (): void {
    config()->set('work-pack.enforce_permissions', false);
    $this->actingAs(TestUser::create(['name' => 'Worker']));
    $instruction = WorkInstruction::factory()->create([
        'status' => WorkInstructionStatus::Published,
        'metadata' => ['prerequisites' => [[
            'title' => 'Safety', 'is_blocking' => false,
            'media_id' => '00000000-0000-4000-8000-000000000000',
        ]]],
    ]);
    Livewire::test(ExecuteWorkInstruction::class, ['record' => $instruction->getKey()])
        ->assertSee('No media selected or media unavailable.');
});
