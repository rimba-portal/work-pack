<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum WorkInstructionStatus: string implements HasColor, HasIcon, HasLabel
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Published = 'published';
    case Archived = 'archived';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Draft', self::InReview => 'In review', self::Published => 'Published', self::Archived => 'Archived',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray', self::InReview => 'warning', self::Published => 'success', self::Archived => 'danger',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Draft => 'heroicon-o-pencil', self::InReview => 'heroicon-o-eye', self::Published => 'heroicon-o-check-circle', self::Archived => 'heroicon-o-archive-box',
        };
    }
}
