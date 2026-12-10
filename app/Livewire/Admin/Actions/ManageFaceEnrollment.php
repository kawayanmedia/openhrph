<?php

namespace App\Livewire\Admin\Actions;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ManageFaceEnrollment extends Action
{
    public string $name = 'Face ID';

    public string $confirmButtonText = 'Manage Face ID';

    public function handle(Request $request, array $fields, Collection $models): mixed
    {
        $employee = $models->first();

        if ($employee === null) {
            return self::message('Select an employee first.');
        }

        return redirect()->route('admin.employee.face', ['employee' => $employee->getKey()]);
    }
}
