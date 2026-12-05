<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Gate;
use Rimba\WorkPack\Enums\WorkInstructionStatus;
use Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource;
use Rimba\WorkPack\Services\SchemaCompiler;

class EditWorkInstruction extends EditRecord
{
    protected static string $resource = WorkInstructionResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['form_schema'] = app(SchemaCompiler::class)->compile($data['form_schema'] ?? []);

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('publish')->requiresConfirmation()
            ->visible(fn (): bool => Gate::allows('publish', $this->record))
            ->action(function (): void {
                Gate::authorize('publish', $this->record);
                Gate::authorize('update', $this->record);
                $data = $this->mutateFormDataBeforeSave($this->form->getState());
                $data['status'] = WorkInstructionStatus::Published;
                $this->record->update($data);
                $this->redirect(WorkInstructionResource::getUrl('view', ['record' => $this->record]));
            })];
    }
}
