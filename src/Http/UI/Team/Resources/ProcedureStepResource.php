<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Http\UI\Team\Resources;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Rimba\WorkPack\Enums\StepInputType;
use Rimba\WorkPack\Enums\WorkFunction;
use Rimba\WorkPack\Http\UI\Team\Resources\ProcedureStepResource\Pages\ManageProcedureSteps;
use Rimba\WorkPack\Models\ProcedureStep;

class ProcedureStepResource extends Resource
{
    protected static ?string $model = ProcedureStep::class;

    public static function fields(bool $ignoreRecord = true): array
    {
        return [
            TextInput::make('code')->required()->maxLength(255)->unique(table: ProcedureStep::class, ignoreRecord: $ignoreRecord),
            Select::make('work_function')->options(WorkFunction::class),
            Textarea::make('action')->required(),
            Textarea::make('key_points'),
            FileUpload::make('visual_reference')->image()->disk(config('work-pack.storage_disk'))->directory(config('work-pack.storage_directory')),
            Select::make('input_type')->options(StepInputType::class)->default('checkbox')->required(),
            Section::make('Measurement limits')->schema([
                TextInput::make('default_validation.min')->numeric(),
                TextInput::make('default_validation.max')->numeric()->gte('default_validation.min'),
            ]),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(static::fields());
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->searchable(), TextColumn::make('action')->searchable()->limit(80),
            TextColumn::make('work_function')->badge(), TextColumn::make('input_type')->badge(),
        ])->recordActions([EditAction::make()])->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageProcedureSteps::route('/')];
    }
}
