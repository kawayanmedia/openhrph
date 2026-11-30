<?php

namespace App\Livewire\Admin\Actions\Government;

use App\Livewire\Admin\Actions\Action;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Opens the CS Form 6 (Application for Leave) of the selected request.
 */
class PrintLeaveApplication extends Action
{
    public string $name = 'Print CS Form 6';

    public function fields(Request $request): array
    {
        return [];
    }

    public function handle(Request $request, array $fields, Collection $models): mixed
    {
        $leaveRequest = $models->first();

        if ($leaveRequest === null) {
            return self::message('Select a leave request first.');
        }

        return redirect()->route('admin.documents.leave-application', ['leaveRequest' => $leaveRequest->getKey()]);
    }
}
