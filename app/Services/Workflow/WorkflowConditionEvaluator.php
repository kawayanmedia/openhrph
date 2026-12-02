<?php

namespace App\Services\Workflow;

use Illuminate\Database\Eloquent\Model;

/**
 * Evaluates the declarative branch rules of a workflow condition step.
 *
 * Rules only read a single attribute of the subject or a value from the
 * instance metadata; nothing user-supplied is ever executed.
 */
class WorkflowConditionEvaluator
{
    public const OPERATORS = ['=', '!=', '>', '>=', '<', '<=', 'in', 'not_in', 'empty', 'not_empty'];

    public const VALUELESS_OPERATORS = ['empty', 'not_empty'];

    public function isValidField(string $field): bool
    {
        return preg_match('/^(subject\.[A-Za-z_][A-Za-z0-9_]*|metadata\.[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z0-9_]+)*)$/', $field) === 1;
    }

    /**
     * @return array<int, scalar>
     */
    public function listValue(mixed $value): array
    {
        $items = is_array($value) ? $value : explode(',', (string) $value);

        return array_values(array_filter(
            array_map(fn ($item) => is_string($item) ? trim($item) : $item, $items),
            fn ($item) => is_scalar($item) && $item !== ''
        ));
    }

    /**
     * Pick the key of the step a condition leads to: the first matching
     * branch, otherwise the step's own `next` (the "otherwise" path).
     *
     * @param  array<string, mixed>  $step
     * @param  array<string, mixed>  $metadata
     */
    public function nextKey(array $step, ?Model $subject, array $metadata): ?string
    {
        foreach ($step['branches'] ?? [] as $branch) {
            if ($this->matches($branch, $subject, $metadata)) {
                return $branch['next'];
            }
        }

        return $step['next'] ?? null;
    }

    /**
     * @param  array{field: string, operator: string, value?: mixed}  $branch
     * @param  array<string, mixed>  $metadata
     */
    public function matches(array $branch, ?Model $subject, array $metadata): bool
    {
        $actual = $this->resolve($branch['field'], $subject, $metadata);
        $expected = $branch['value'] ?? null;

        return match ($branch['operator']) {
            'empty' => $this->isEmpty($actual),
            'not_empty' => ! $this->isEmpty($actual),
            'in' => $this->inList($actual, $expected),
            'not_in' => ! $this->inList($actual, $expected),
            '=' => $this->compare($actual, $expected) === 0,
            '!=' => $this->compare($actual, $expected) !== 0,
            '>' => ($c = $this->compare($actual, $expected)) !== null && $c > 0,
            '>=' => ($c = $this->compare($actual, $expected)) !== null && $c >= 0,
            '<' => ($c = $this->compare($actual, $expected)) !== null && $c < 0,
            '<=' => ($c = $this->compare($actual, $expected)) !== null && $c <= 0,
            default => false,
        };
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    protected function resolve(string $field, ?Model $subject, array $metadata): mixed
    {
        [$source, $path] = explode('.', $field, 2);

        if ($source === 'metadata') {
            return data_get($metadata, $path);
        }

        if ($subject === null || in_array($path, $subject->getHidden(), true)) {
            return null;
        }

        return array_key_exists($path, $subject->getAttributes()) ? $subject->getAttribute($path) : null;
    }

    protected function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }

    protected function inList(mixed $actual, mixed $expected): bool
    {
        foreach ($this->listValue($expected) as $item) {
            if ($this->compare($actual, $item) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns null when the values are not comparable (e.g. a missing value).
     */
    protected function compare(mixed $actual, mixed $expected): ?int
    {
        if ($actual instanceof \DateTimeInterface) {
            $actual = $actual->format('Y-m-d');
        } elseif ($actual instanceof \BackedEnum) {
            $actual = $actual->value;
        }

        if ($this->isEmpty($actual) || ! is_scalar($actual)) {
            return $expected === null ? 0 : null;
        }

        if (is_bool($actual)) {
            $actual = $actual ? '1' : '0';
        }

        if (is_numeric($actual) && is_numeric($expected)) {
            return (float) $actual <=> (float) $expected;
        }

        return strcasecmp((string) $actual, (string) $expected) <=> 0;
    }
}
