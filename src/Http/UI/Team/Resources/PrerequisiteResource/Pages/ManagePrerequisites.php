<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Http\UI\Team\Resources\PrerequisiteResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Rimba\WorkPack\Http\UI\Team\Resources\PrerequisiteResource;

class ManagePrerequisites extends ManageRecords
{
    protected static string $resource = PrerequisiteResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
