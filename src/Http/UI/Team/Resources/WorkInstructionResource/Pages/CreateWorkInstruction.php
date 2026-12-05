<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource;
use Rimba\WorkPack\Services\SchemaCompiler;

class CreateWorkInstruction extends CreateRecord
{
    protected static string $resource = WorkInstructionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['author_id'] = auth()->id();
        $data['form_schema'] = app(SchemaCompiler::class)->compile($data['form_schema'] ?? []);

        return $data;
    }
}
