<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum ExecutionStatus: string implements HasColor, HasIcon, HasLabel
{
    case InProgress = 'in_progress';
    case Passed = 'passed';
    case Failed = 'failed';
    case Escalated = 'escalated';

    public function getLabel(): string
    {
        return match ($this) {
            self::InProgress => 'In progress', self::Passed => 'Passed', self::Failed => 'Failed', self::Escalated => 'Escalated',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::InProgress => 'info', self::Passed => 'success', self::Failed => 'danger', self::Escalated => 'warning',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::InProgress => 'heroicon-o-clock', self::Passed => 'heroicon-o-check-circle', self::Failed => 'heroicon-o-x-circle', self::Escalated => 'heroicon-o-exclamation-triangle',
        };
    }
}
