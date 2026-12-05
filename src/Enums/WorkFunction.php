<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum WorkFunction: string implements HasColor, HasIcon, HasLabel
{
    case Operations = 'operations';
    case Technical = 'technical';
    case Administrative = 'administrative';

    public function getLabel(): string
    {
        return match ($this) {
            self::Operations => 'Operations & Production', self::Technical => 'Technical & Specialist', self::Administrative => 'Corporate & Administrative',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Operations => 'warning', self::Technical => 'info', self::Administrative => 'success',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Operations => 'heroicon-o-wrench-screwdriver', self::Technical => 'heroicon-o-cpu-chip', self::Administrative => 'heroicon-o-document-text',
        };
    }
}
