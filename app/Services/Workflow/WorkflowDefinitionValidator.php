<?php

namespace App\Services\Workflow;

use Illuminate\Validation\ValidationException;

/**
 * Validates the JSON step configuration of a workflow definition.
 *
 * No user-supplied PHP or expressions are evaluated anywhere; the engine only
 * understands the declarative assignee types below.
 */
class WorkflowDefinitionValidator
{
    public const ASSIGNEE_TYPES = ['user', 'role', 'group', 'unit', 'employee'];

    public const STEP_APPROVAL = 'approval';

    public const STEP_CONDITION = 'condition';

    public const STEP_TYPES = [self::STEP_APPROVAL, self::STEP_CONDITION];

    public function __construct(private readonly WorkflowConditionEvaluator $evaluator) {}

    /**
     * @param  array<string, mixed>|null  $configuration
     * @return array<int, array<string, mixed>>
     */
    public function normalize(?array $configuration, string $attribute = 'configuration'): array
    {
        $steps = $configuration['steps'] ?? null;

        if (! is_array($steps) || $steps === []) {
            throw ValidationException::withMessages([
                $attribute => 'A workflow needs at least one approval step.',
            ]);
        }

        $steps = array_values($steps);
        $normalized = [];
        $seenKeys = [];

        foreach ($steps as $index => $step) {
            if (! is_array($step)) {
                throw ValidationException::withMessages([
                    $attribute => 'Each workflow step must be an object.',
                ]);
            }

            $key = (string) ($step['key'] ?? 'step_'.($index + 1));

            if (! preg_match('/^[a-z0-9_\-]+$/', $key)) {
                throw ValidationException::withMessages([
                    $attribute => "Step key '{$key}' may only contain letters, numbers, hyphens and underscores.",
                ]);
            }

            if (isset($seenKeys[$key])) {
                throw ValidationException::withMessages([
                    $attribute => "Step key '{$key}' is duplicated.",
                ]);
            }

            $seenKeys[$key] = true;

            $type = (string) ($step['type'] ?? self::STEP_APPROVAL);

            if (! in_array($type, self::STEP_TYPES, true)) {
                throw ValidationException::withMessages([
                    $attribute => "Step '{$key}' has an unsupported type.",
                ]);
            }

            $mode = (string) ($step['mode'] ?? 'all');

            if (! in_array($mode, ['all', 'any'], true)) {
                throw ValidationException::withMessages([
                    $attribute => "Step '{$key}' must use mode 'all' or 'any'.",
                ]);
            }

            $dueDays = $step['due_days'] ?? null;

            if ($dueDays !== null && (! is_numeric($dueDays) || (int) $dueDays < 0)) {
                throw ValidationException::withMessages([
                    $attribute => "Step '{$key}' has an invalid due_days value.",
                ]);
            }

            $normalized[] = [
                'key' => $key,
                'name' => (string) ($step['name'] ?? ucfirst(str_replace(['_', '-'], ' ', $key))),
                'type' => $type,
                'mode' => $mode,
                'order' => $index + 1,
                'due_days' => $type === self::STEP_APPROVAL && $dueDays !== null ? (int) $dueDays : null,
                'assignees' => $type === self::STEP_APPROVAL
                    ? $this->normalizeAssignees($step['assignees'] ?? null, $key, $attribute)
                    : [],
                'branches' => $type === self::STEP_CONDITION
                    ? $this->normalizeBranches($step['branches'] ?? null, $key, $attribute)
                    : [],
                'next' => $this->defaultNext($step, $steps, $index),
                'position' => $this->normalizePosition($step['position'] ?? null),
            ];
        }

        $this->assertGraph($normalized, $attribute);

        return $normalized;
    }

    /**
     * @param  array<int|string, mixed>|null  $assignees
     * @return array<int, array{type: string, value: int|string, label: mixed}>
     */
    protected function normalizeAssignees(mixed $assignees, string $key, string $attribute): array
    {
        if (! is_array($assignees) || $assignees === []) {
            throw ValidationException::withMessages([
                $attribute => "Step '{$key}' needs at least one assignee.",
            ]);
        }

        $normalized = [];

        foreach ($assignees as $assignee) {
            $type = is_array($assignee) ? (string) ($assignee['type'] ?? '') : '';

            if (! in_array($type, self::ASSIGNEE_TYPES, true)) {
                throw ValidationException::withMessages([
                    $attribute => "Step '{$key}' has an unsupported assignee type.",
                ]);
            }

            $value = $assignee['value'] ?? $assignee['id'] ?? null;

            if ($value === null || $value === '') {
                throw ValidationException::withMessages([
                    $attribute => "Step '{$key}' has an assignee without a value.",
                ]);
            }

            $normalized[] = [
                'type' => $type,
                'value' => $type === 'user' || $type === 'unit' || $type === 'employee'
                    ? (int) $value
                    : (string) $value,
                'label' => $assignee['label'] ?? null,
            ];
        }

        return $normalized;
    }

    /**
     * @return array<int, array{field: string, operator: string, value: mixed, next: string|null}>
     */
    protected function normalizeBranches(mixed $branches, string $key, string $attribute): array
    {
        if (! is_array($branches) || $branches === []) {
            throw ValidationException::withMessages([
                $attribute => "Condition '{$key}' needs at least one branch.",
            ]);
        }

        $normalized = [];

        foreach (array_values($branches) as $branch) {
            if (! is_array($branch)) {
                throw ValidationException::withMessages([
                    $attribute => "Condition '{$key}' has an invalid branch.",
                ]);
            }

            $field = (string) ($branch['field'] ?? '');

            if (! $this->evaluator->isValidField($field)) {
                throw ValidationException::withMessages([
                    $attribute => "Condition '{$key}' must test 'subject.<attribute>' or 'metadata.<key>'.",
                ]);
            }

            $operator = (string) ($branch['operator'] ?? '');

            if (! in_array($operator, WorkflowConditionEvaluator::OPERATORS, true)) {
                throw ValidationException::withMessages([
                    $attribute => "Condition '{$key}' uses an unsupported operator.",
                ]);
            }

            $value = $branch['value'] ?? null;

            if (in_array($operator, WorkflowConditionEvaluator::VALUELESS_OPERATORS, true)) {
                $value = null;
            } elseif (in_array($operator, ['in', 'not_in'], true)) {
                $value = $this->evaluator->listValue($value);

                if ($value === []) {
                    throw ValidationException::withMessages([
                        $attribute => "Condition '{$key}' needs at least one value for '{$operator}'.",
                    ]);
                }
            } elseif (! is_scalar($value) || $value === '') {
                throw ValidationException::withMessages([
                    $attribute => "Condition '{$key}' needs a value to compare against.",
                ]);
            }

            $normalized[] = [
                'field' => $field,
                'operator' => $operator,
                'value' => $value,
                'next' => isset($branch['next']) && $branch['next'] !== '' ? (string) $branch['next'] : null,
            ];
        }

        return $normalized;
    }

    /**
     * An explicit `next` (including null for "finish") wins; otherwise a step
     * continues to the following step in the list, which keeps linear
     * definitions working unchanged.
     *
     * @param  array<string, mixed>  $step
     * @param  array<int, mixed>  $steps
     */
    protected function defaultNext(array $step, array $steps, int $index): ?string
    {
        if (array_key_exists('next', $step)) {
            return $step['next'] === null || $step['next'] === '' ? null : (string) $step['next'];
        }

        $following = $steps[$index + 1] ?? null;

        if (! is_array($following)) {
            return null;
        }

        return (string) ($following['key'] ?? 'step_'.($index + 2));
    }

    /**
     * @return array{x: float, y: float}|null
     */
    protected function normalizePosition(mixed $position): ?array
    {
        if (! is_array($position) || ! is_numeric($position['x'] ?? null) || ! is_numeric($position['y'] ?? null)) {
            return null;
        }

        return ['x' => round((float) $position['x'], 2), 'y' => round((float) $position['y'], 2)];
    }

    /**
     * @param  array<int, array<string, mixed>>  $steps
     */
    protected function assertGraph(array $steps, string $attribute): void
    {
        $byKey = collect($steps)->keyBy('key');

        foreach ($steps as $step) {
            $targets = array_merge([$step['next']], array_column($step['branches'], 'next'));

            foreach (array_filter($targets, fn ($target) => $target !== null) as $target) {
                if (! $byKey->has($target)) {
                    throw ValidationException::withMessages([
                        $attribute => "Step '{$step['key']}' points to unknown step '{$target}'.",
                    ]);
                }
            }
        }

        if (collect($steps)->doesntContain(fn (array $step) => $step['type'] === self::STEP_APPROVAL)) {
            throw ValidationException::withMessages([
                $attribute => 'A workflow needs at least one approval step.',
            ]);
        }

        $reachable = [];
        $queue = [$steps[0]['key']];

        while ($queue !== []) {
            $key = array_shift($queue);

            if (isset($reachable[$key])) {
                continue;
            }

            $reachable[$key] = true;
            $step = $byKey[$key];

            foreach (array_merge([$step['next']], array_column($step['branches'], 'next')) as $target) {
                if ($target !== null) {
                    $queue[] = $target;
                }
            }
        }

        foreach ($steps as $step) {
            if (! isset($reachable[$step['key']])) {
                throw ValidationException::withMessages([
                    $attribute => "Step '{$step['key']}' can never be reached from the first step.",
                ]);
            }
        }

        $state = [];

        foreach ($steps as $step) {
            if ($this->hasCycle($step['key'], $byKey->all(), $state)) {
                throw ValidationException::withMessages([
                    $attribute => 'A workflow cannot loop back to an earlier step.',
                ]);
            }
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $byKey
     * @param  array<string, int>  $state  1 = visiting, 2 = done
     */
    protected function hasCycle(string $key, array $byKey, array &$state): bool
    {
        if (($state[$key] ?? 0) === 2) {
            return false;
        }

        if (($state[$key] ?? 0) === 1) {
            return true;
        }

        $state[$key] = 1;

        foreach (array_merge([$byKey[$key]['next']], array_column($byKey[$key]['branches'], 'next')) as $target) {
            if ($target !== null && $this->hasCycle($target, $byKey, $state)) {
                return true;
            }
        }

        $state[$key] = 2;

        return false;
    }

    /**
     * @param  array<string, mixed>|null  $configuration
     */
    public function assertValid(?array $configuration): void
    {
        $this->normalize($configuration);
    }
}
