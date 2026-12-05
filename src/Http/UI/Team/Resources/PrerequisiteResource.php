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
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Rimba\WorkPack\Enums\PrerequisiteCategory;
use Rimba\WorkPack\Enums\WorkFunction;
use Rimba\WorkPack\Http\UI\Team\Resources\PrerequisiteResource\Pages\ManagePrerequisites;
use Rimba\WorkPack\Models\Prerequisite;

class PrerequisiteResource extends Resource
{
    protected static ?string $model = Prerequisite::class;

    public static function fields(bool $ignoreRecord = true): array
    {
        return [
            TextInput::make('code')->required()->maxLength(255)->unique(table: Prerequisite::class, ignoreRecord: $ignoreRecord),
            Select::make('category')->options(PrerequisiteCategory::class)->required(),
            Select::make('work_function')->options(WorkFunction::class),
            TextInput::make('title')->required()->maxLength(255),
            Textarea::make('description'),
            FileUpload::make('visual_reference')->image()->disk(config('work-pack.storage_disk'))->directory(config('work-pack.storage_directory')),
            Toggle::make('is_blocking_default')->default(true),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(static::fields());
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->searchable(), TextColumn::make('title')->searchable(),
            TextColumn::make('category')->badge(), TextColumn::make('work_function')->badge(),
        ])->recordActions([EditAction::make()])->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePrerequisites::route('/')];
    }
}
