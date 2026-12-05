<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum PrerequisiteCategory: string implements HasColor, HasIcon, HasLabel
{
    case Ppe = 'ppe';
    case Cyber = 'cyber';
    case Tool = 'tool';
    case Hazard = 'hazard';
    case Training = 'training';

    public function getLabel(): string
    {
        return match ($this) {
            self::Ppe => 'PPE', self::Cyber => 'Cyber', self::Tool => 'Tool', self::Hazard => 'Hazard', self::Training => 'Training',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Ppe, self::Hazard => 'warning', self::Cyber => 'info', self::Tool => 'gray', self::Training => 'success',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Ppe => 'heroicon-o-shield-check', self::Cyber => 'heroicon-o-lock-closed', self::Tool => 'heroicon-o-wrench', self::Hazard => 'heroicon-o-exclamation-triangle', self::Training => 'heroicon-o-academic-cap',
        };
    }
}
