<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Http\UI\Team\Resources\ProcedureStepResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Rimba\WorkPack\Http\UI\Team\Resources\ProcedureStepResource;

class ManageProcedureSteps extends ManageRecords
{
    protected static string $resource = ProcedureStepResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
