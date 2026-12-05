<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Gate;
use Rimba\WorkPack\Enums\WorkInstructionStatus;
use Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource;
use Rimba\WorkPack\Models\WorkInstruction;
use Rimba\WorkPack\Services\WorkInstructionService;

class ViewWorkInstruction extends ViewRecord
{
    protected static string $resource = WorkInstructionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('createRevision')->label('Create New Revision')
                ->visible(fn (): bool => $this->record->status === WorkInstructionStatus::Published && Gate::allows('create', WorkInstruction::class))
                ->action(function (): void {
                    $workInstruction = app(WorkInstructionService::class)->revise($this->record);
                    $page = Gate::allows('update', $workInstruction) ? 'edit' : 'view';
                    $this->redirect(WorkInstructionResource::getUrl($page, ['record' => $workInstruction]));
                }),
        ];
    }
}
