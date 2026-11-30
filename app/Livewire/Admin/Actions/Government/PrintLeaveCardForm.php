<?php

namespace App\Livewire\Admin\Actions\Government;

use App\Livewire\Admin\Actions\Action;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Opens one of the printed CSC leave forms for the employee of the selected
 * card rows.
 */
class PrintLeaveCardForm extends Action
{
    public string $name = 'Print Statement of Leave';

    public function fields(Request $request): array
    {
        return [];
    }

    public function handle(Request $request, array $fields, Collection $models): mixed
    {
        $employeeId = $models
            ->map(fn ($model) => $model->employee_id)
            ->filter()
            ->first();

        if ($employeeId === null) {
            return self::message('Select a leave card row with an employee first.');
        }

        return redirect()->route('admin.documents.statement-of-leave', ['employee' => $employeeId]);
    }
}
