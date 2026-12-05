<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Rimba\WorkPack\Models\Prerequisite;
use Rimba\WorkPack\Models\ProcedureStep;

class SchemaCompiler
{
    public function prerequisite(Prerequisite $item): array
    {
        return [
            'prerequisite_id' => $item->getKey(),
            'code' => $item->code,
            'category' => $item->category->value,
            'title' => $item->title,
            'description' => $item->description,
            'visual_reference' => $item->visual_reference,
            'is_blocking' => $item->is_blocking_default,
        ];
    }

    public function procedureStep(ProcedureStep $item): array
    {
        return [
            'procedure_step_id' => $item->getKey(),
            'code' => $item->code,
            'action' => $item->action,
            'key_points' => $item->key_points,
            'visual_reference' => $item->visual_reference,
            'input_type' => $item->input_type->value,
            'validation' => $item->default_validation ?? [],
        ];
    }

    public function compile(array $blocks): array
    {
        $ids = [];

        return array_map(function (array $block) use (&$ids): array {
            $id = Arr::get($block, 'data.block_id');
            if (! is_string($id) || $id === '' || in_array($id, $ids, true)) {
                $id = (string) Str::uuid();
            }

            $ids[] = $id;
            $block['data']['block_id'] = $id;

            return $block;
        }, array_values($blocks));
    }
}
