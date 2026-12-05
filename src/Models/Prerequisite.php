<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Rimba\WorkPack\Database\Factories\PrerequisiteFactory;
use Rimba\WorkPack\Enums\PrerequisiteCategory;
use Rimba\WorkPack\Enums\WorkFunction;

#[Unguarded]
#[Table(name: 'wp_prerequisites')]
class Prerequisite extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['category' => PrerequisiteCategory::class, 'work_function' => WorkFunction::class, 'is_blocking_default' => 'boolean'];
    }

    protected static function newFactory(): PrerequisiteFactory
    {
        return PrerequisiteFactory::new();
    }
}
