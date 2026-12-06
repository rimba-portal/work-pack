<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource\Pages;

use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Rimba\PictureDatabase\Support\PictureReference;
use Rimba\WorkPack\Enums\ExecutionStatus;
use Rimba\WorkPack\Enums\StepInputType;
use Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource;
use Rimba\WorkPack\Services\WorkInstructionService;

class ExecuteWorkInstruction extends Page
{
    use InteractsWithRecord;

    protected static string $resource = WorkInstructionResource::class;

    protected string $view = 'bites::work-pack.filament.pages.execute-work-instruction';

    public ?array $data = [];

    #[Locked]
    public string $startedAt;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        Gate::authorize('execute', $this->record);
        $this->startedAt = now()->toIso8601String();
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        $prerequisites = [];
        foreach ($this->record->metadata['prerequisites'] ?? [] as $index => $item) {
            $field = Checkbox::make("prerequisite_checks.{$index}")->label($item['title'] ?? 'Prerequisite')
                ->helperText($item['description'] ?? null);
            if ($item['is_blocking'] ?? false) {
                $field->accepted();
            }

            $prerequisites[] = $field;
            if (! empty($item['visual_reference'])) {
                $prerequisites[] = $this->visualEntry("prerequisite_visual_{$index}", $item['visual_reference']);
            }
        }

        $steps = [];
        foreach ($this->record->form_schema ?? [] as $index => $block) {
            $data = $block['data'] ?? [];
            if (in_array($block['type'] ?? null, ['safety_callout', 'section_divider'], true)) {
                $steps[] = TextEntry::make("display_{$index}")->hiddenLabel()->state($data['text'] ?? $data['title'] ?? '');

                continue;
            }

            $id = $data['block_id'] ?? '';
            $label = $data['action'] ?? 'Step';
            $field = match (StepInputType::tryFrom($data['input_type'] ?? '')) {
                StepInputType::Checkbox => Checkbox::make("responses.{$id}")->accepted(),
                StepInputType::Measurement => TextInput::make("responses.{$id}")->numeric()->required()
                    ->minValue($data['validation']['min'] ?? null)->maxValue($data['validation']['max'] ?? null),
                StepInputType::EvidenceUpload => FileUpload::make("responses.{$id}")->required()
                    ->preventFilePathTampering()
                    ->disk(config('work-pack.storage_disk'))->directory(config('work-pack.storage_directory').'/executions'),
                StepInputType::TextInput => TextInput::make("responses.{$id}")->required(),
                default => throw new \LogicException('The instruction contains an invalid input type.'),
            };
            $steps[] = $field->label($label)->helperText($data['key_points'] ?? null);
            if (! empty($data['visual_reference'])) {
                $steps[] = $this->visualEntry("step_visual_{$index}", $data['visual_reference']);
            }
        }

        $signoff = [];
        foreach (['pass_fail_criteria' => 'Pass/fail criteria', 'escalation_rule' => 'Escalation rule'] as $key => $label) {
            if (! empty($this->record->metadata[$key])) {
                $signoff[] = TextEntry::make("display_{$key}")->label($label)->state($this->record->metadata[$key]);
            }
        }

        return $schema->components([
            Wizard::make([
                Wizard\Step::make('Prerequisites')->schema($prerequisites),
                Wizard\Step::make('Procedure')->schema($steps),
                Wizard\Step::make('Sign-Off')->schema([
                    ...$signoff,
                    Select::make('result')->label('Result')->options([
                        ExecutionStatus::Passed->value => 'Passed', ExecutionStatus::Failed->value => 'Failed',
                        ExecutionStatus::Escalated->value => 'Escalated',
                    ])->required(),
                    Textarea::make('signoff_notes'),
                    Checkbox::make('digital_signoff')->label('I confirm this execution record is accurate')->accepted(),
                ]),
            ]),
        ])->statePath('data');
    }

    public function submit(): void
    {
        Gate::authorize('execute', $this->record);
        app(WorkInstructionService::class)->complete($this->record, auth()->user(), $this->form->getState(), $this->startedAt);
        Notification::make()->title('Execution recorded')->success()->send();
        $this->redirect(WorkInstructionResource::getUrl('index'));
    }

    private function visualEntry(string $name, string $reference): ImageEntry
    {
        $disk = PictureReference::isReference($reference) ? config('picture-database.disk') : config('work-pack.storage_disk');

        return ImageEntry::make($name)->hiddenLabel()->state(PictureReference::path($reference))->disk($disk);
    }
}
