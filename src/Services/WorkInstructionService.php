<?php

declare(strict_types=1);

namespace Rimba\WorkPack\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Rimba\WorkPack\Enums\ExecutionStatus;
use Rimba\WorkPack\Enums\StepInputType;
use Rimba\WorkPack\Enums\WorkInstructionStatus;
use Rimba\WorkPack\Models\WorkInstruction;
use Rimba\WorkPack\Models\WorkInstructionExecution;

class WorkInstructionService
{
    public function revise(WorkInstruction $instruction): WorkInstruction
    {
        Gate::authorize('create', WorkInstruction::class);
        Gate::authorize('view', $instruction);
        abort_unless($instruction->status === WorkInstructionStatus::Published, 403);
        if (! preg_match('/^(\d+)\.(\d+)$/', $instruction->version, $parts)) {
            throw ValidationException::withMessages(['version' => 'The version must have the format major.minor.']);
        }

        return DB::transaction(function () use ($instruction, $parts): WorkInstruction {
            $minor = (int) $parts[2] + 1;
            while (WorkInstruction::query()->where('document_id', $instruction->document_id)->where('version', $parts[1].'.'.$minor)->exists()) {
                $minor++;
            }

            $workInstruction = $instruction->replicate();
            $workInstruction->version = $parts[1].'.'.$minor;
            $workInstruction->status = WorkInstructionStatus::Draft;
            $workInstruction->author_id = auth()->id();
            $workInstruction->save();

            return $workInstruction;
        });
    }

    public function complete(WorkInstruction $instruction, Authenticatable $user, array $data, mixed $startedAt): WorkInstructionExecution
    {
        Gate::forUser($user)->authorize('execute', $instruction);
        $rules = [
            'result' => ['required', Rule::in([ExecutionStatus::Passed->value, ExecutionStatus::Failed->value, ExecutionStatus::Escalated->value])],
            'digital_signoff' => ['accepted'],
            'signoff_notes' => ['nullable', 'string'],
        ];
        foreach ($instruction->metadata['prerequisites'] ?? [] as $index => $item) {
            if ($item['is_blocking'] ?? false) {
                $rules["prerequisite_checks.{$index}"] = ['accepted'];
            } else {
                $rules["prerequisite_checks.{$index}"] = ['nullable', 'boolean'];
            }
        }

        $stepIds = [];
        foreach ($instruction->form_schema ?? [] as $block) {
            if (in_array($block['type'] ?? null, ['safety_callout', 'section_divider'], true)) {
                continue;
            }

            if (! in_array($block['type'] ?? null, ['library_step', 'custom_step'], true) || ! is_array($block['data'] ?? null)) {
                throw ValidationException::withMessages(['form_schema' => 'The instruction contains an invalid procedure block.']);
            }

            $step = $block['data'];
            $id = $step['block_id'] ?? null;
            if (! is_string($id) || ! preg_match('/^[a-zA-Z0-9_-]+$/', $id) || in_array($id, $stepIds, true)) {
                throw ValidationException::withMessages(['form_schema' => 'The instruction contains an invalid step identifier.']);
            }

            $stepIds[] = $id;
            $type = StepInputType::tryFrom($step['input_type'] ?? '');
            if (! $type) {
                throw ValidationException::withMessages(['form_schema' => 'The instruction contains an invalid input type.']);
            }

            $fieldRules = match ($type) {
                StepInputType::Checkbox => ['accepted'],
                StepInputType::Measurement => ['required', 'numeric'],
                StepInputType::EvidenceUpload, StepInputType::TextInput => ['required', 'string'],
            };
            if ($type === StepInputType::Measurement) {
                foreach (['min', 'max'] as $limit) {
                    $value = $step['validation'][$limit] ?? null;
                    if ($value !== null && $value !== '') {
                        if (! is_numeric($value)) {
                            throw ValidationException::withMessages(['form_schema' => 'The instruction contains an invalid measurement limit.']);
                        }

                        $fieldRules[] = $limit.':'.$value;
                    }
                }
            }

            $rules["responses.{$id}"] = $fieldRules;
        }

        $validated = Validator::make($data, $rules)->validate();

        return $instruction->executions()->create([
            'work_instruction_version' => $instruction->version,
            'executed_by' => $user->getAuthIdentifier(),
            'started_at' => $startedAt,
            'completed_at' => now(),
            'status' => $validated['result'],
            'prerequisite_checks' => $validated['prerequisite_checks'] ?? [],
            'responses' => $validated['responses'] ?? [],
            'signoff_notes' => $validated['signoff_notes'] ?? null,
        ]);
    }
}
