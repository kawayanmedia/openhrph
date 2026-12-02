<?php

namespace App\Services\Workflow;

use App\Models\Employee;
use App\Models\Group;
use App\Models\OrganizationUnit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Selectable approvers for the workflow designer, keyed by assignee type.
 */
class AssigneeOptions
{
    private const EMPLOYEE_LIMIT = 1000;

    /**
     * @return array{user: array<int, array{value: int|string, label: string}>, role: array<int, array{value: int|string, label: string}>, group: array<int, array{value: int|string, label: string}>, unit: array<int, array{value: int|string, label: string}>, employee: array<int, array{value: int|string, label: string}>}
     */
    public function all(): array
    {
        return [
            'user' => User::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (User $user) => ['value' => $user->id, 'label' => (string) $user->name])->all(),
            'role' => $this->roles(),
            'group' => Group::query()->orderBy('name')->pluck('name')->unique()
                ->map(fn ($name) => ['value' => (string) $name, 'label' => (string) $name])->values()->all(),
            'unit' => OrganizationUnit::query()->orderBy('name')->get(['id', 'name', 'code'])
                ->map(fn (OrganizationUnit $unit) => [
                    'value' => $unit->id,
                    'label' => trim($unit->name.($unit->code ? " ({$unit->code})" : '')),
                ])->all(),
            'employee' => Employee::query()->limit(self::EMPLOYEE_LIMIT)->get()
                ->map(fn (Employee $employee) => ['value' => $employee->id, 'label' => (string) $employee->fullname])
                ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)->values()->all(),
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    protected function roles(): array
    {
        if (! Schema::hasTable('roles')) {
            return [];
        }

        return DB::table('roles')->orderBy('name')->pluck('name')->unique()
            ->map(fn ($name) => ['value' => (string) $name, 'label' => (string) $name])->values()->all();
    }
}
