<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum StepInputType: string implements HasColor, HasIcon, HasLabel
{
    case Checkbox = 'checkbox';
    case Measurement = 'measurement';
    case EvidenceUpload = 'evidence_upload';
    case TextInput = 'text_input';

    public function getLabel(): string
    {
        return match ($this) {
            self::Checkbox => 'Confirmation', self::Measurement => 'Measurement', self::EvidenceUpload => 'Evidence upload', self::TextInput => 'Text input',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Checkbox => 'success', self::Measurement => 'warning', self::EvidenceUpload => 'info', self::TextInput => 'gray',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Checkbox => 'heroicon-o-check-circle', self::Measurement => 'heroicon-o-calculator', self::EvidenceUpload => 'heroicon-o-camera', self::TextInput => 'heroicon-o-pencil',
        };
    }
}
