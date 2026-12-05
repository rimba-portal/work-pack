<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Http\UI\Team\Resources;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use Rimba\WorkPack\Enums\StepInputType;
use Rimba\WorkPack\Enums\WorkFunction;
use Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource\Pages\CreateWorkInstruction;
use Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource\Pages\EditWorkInstruction;
use Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource\Pages\ExecuteWorkInstruction;
use Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource\Pages\ListWorkInstructions;
use Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource\Pages\ViewWorkInstruction;
use Rimba\WorkPack\Models\Prerequisite;
use Rimba\WorkPack\Models\ProcedureStep;
use Rimba\WorkPack\Models\WorkInstruction;
use Rimba\WorkPack\Services\SchemaCompiler;

class WorkInstructionResource extends Resource
{
    protected static ?string $model = WorkInstruction::class;

    private static function stepFields(): array
    {
        return [
            Hidden::make('block_id')->default(fn (): string => (string) Str::uuid()),
            Textarea::make('action')->required(),
            Textarea::make('key_points'),
            FileUpload::make('visual_reference')->image()->imageEditor()->disk(config('work-pack.storage_disk'))->directory(config('work-pack.storage_directory')),
            Select::make('input_type')->options(StepInputType::class)->default('checkbox')->required(),
            TextInput::make('validation.min')->numeric(),
            TextInput::make('validation.max')->numeric(),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Wizard::make([
                Wizard\Step::make('Document Control & Scope')->schema([
                    Select::make('work_function')->options(WorkFunction::class)->required()->live(),
                    TextInput::make('document_id')->required()->maxLength(255),
                    TextInput::make('version')->default('1.0')->required()->regex('/^\d+\.\d+$/')
                        ->unique(table: WorkInstruction::class, column: 'version', ignoreRecord: true,
                            modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('document_id', $get('document_id'))),
                    TextInput::make('title')->required()->maxLength(255),
                    TextInput::make('parent_sop'),
                    DatePicker::make('effective_date'),
                    TextInput::make('approver_id')->numeric(),
                    Textarea::make('metadata.purpose'),
                    Textarea::make('metadata.scope'),
                ]),
                Wizard\Step::make('Safety, Compliance & Prerequisites')->schema([
                    Repeater::make('metadata.prerequisites')->defaultItems(0)->schema([
                        Select::make('prerequisite_id')->label('Library prerequisite')->searchable()
                            ->options(fn () => Prerequisite::query()->orderBy('title')->pluck('title', 'id')->all())
                            ->live()->required()
                            ->createOptionForm(PrerequisiteResource::fields(ignoreRecord: false))
                            ->createOptionUsing(function (array $data): int {
                                Gate::authorize('create', Prerequisite::class);

                                return Prerequisite::create($data)->getKey();
                            })
                            ->afterStateUpdated(function ($state, Set $set): void {
                                $item = Prerequisite::query()->find($state);
                                if ($item) {
                                    foreach (app(SchemaCompiler::class)->prerequisite($item) as $key => $value) {
                                        $set($key, $value);
                                    }
                                }
                            }),
                        Hidden::make('code'), Hidden::make('category'), Hidden::make('title'),
                        Hidden::make('description'), Hidden::make('visual_reference'),
                        Toggle::make('is_blocking')->default(true),
                    ]),
                ]),
                Wizard\Step::make('Procedure Builder')->schema([
                    Builder::make('form_schema')->blocks([
                        Builder\Block::make('library_step')->schema([
                            Select::make('procedure_step_id')->label('Library step')->searchable()
                                ->options(fn () => ProcedureStep::query()->orderBy('code')->pluck('code', 'id')->all())
                                ->required()->live()->createOptionForm(ProcedureStepResource::fields(ignoreRecord: false))
                                ->createOptionUsing(function (array $data): int {
                                    Gate::authorize('create', ProcedureStep::class);

                                    return ProcedureStep::create($data)->getKey();
                                })
                                ->afterStateUpdated(function ($state, Set $set): void {
                                    $item = ProcedureStep::query()->find($state);
                                    if ($item) {
                                        foreach (app(SchemaCompiler::class)->procedureStep($item) as $key => $value) {
                                            $set($key, $value);
                                        }
                                    }
                                }),
                            Hidden::make('code'),
                            ...self::stepFields(),
                        ]),
                        Builder\Block::make('custom_step')->schema(self::stepFields()),
                        Builder\Block::make('safety_callout')->schema([Textarea::make('text')->required()]),
                        Builder\Block::make('section_divider')->schema([TextInput::make('title')->required()]),
                    ]),
                ]),
                Wizard\Step::make('Quality Verification & Sign-Off')->schema([
                    Textarea::make('metadata.pass_fail_criteria'),
                    Textarea::make('metadata.escalation_rule'),
                    Toggle::make('metadata.requires_signoff')->default(true),
                ]),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('document_id')->searchable()->sortable(),
            TextColumn::make('version'), TextColumn::make('title')->searchable(),
            TextColumn::make('work_function')->badge(), TextColumn::make('status')->badge(),
        ])->recordActions([
            ViewAction::make(), EditAction::make(),
            Action::make('execute')->visible(fn (WorkInstruction $record): bool => Gate::allows('execute', $record))
                ->url(fn (WorkInstruction $record): string => static::getUrl('execute', ['record' => $record])),
        ])->toolbarActions([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('document_id'), TextEntry::make('version'), TextEntry::make('title'),
            TextEntry::make('work_function')->badge(), TextEntry::make('status')->badge(),
            TextEntry::make('parent_sop'), TextEntry::make('effective_date')->date(),
            TextEntry::make('metadata.purpose'), TextEntry::make('metadata.scope'),
            TextEntry::make('metadata.pass_fail_criteria'), TextEntry::make('metadata.escalation_rule'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorkInstructions::route('/'),
            'create' => CreateWorkInstruction::route('/create'),
            'view' => ViewWorkInstruction::route('/{record}'),
            'edit' => EditWorkInstruction::route('/{record}/edit'),
            'execute' => ExecuteWorkInstruction::route('/{record}/execute'),
        ];
    }
}
