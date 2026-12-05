<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Rimba\WorkPack\Enums\WorkFunction;
use Rimba\WorkPack\Http\UI\Team\Resources\WorkInstructionResource;
use Rimba\WorkPack\Models\WorkInstruction;

class ListWorkInstructions extends ListRecords
{
    protected static string $resource = WorkInstructionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make('All')->badge(WorkInstruction::query()->count())];
        foreach (WorkFunction::cases() as $function) {
            $tabs[$function->value] = Tab::make($function->getLabel())
                ->badge(WorkInstruction::query()->where('work_function', $function->value)->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('work_function', $function->value));
        }

        return $tabs;
    }
}
