<?php

namespace App\Livewire\Admin\Attendance;

use App\Livewire\Admin\Support\Navigation;
use App\Models\Employee;
use App\Services\Attendance\FaceEnrollmentService;
use App\Services\FaceRecognition\FaceRecognitionManager;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('layouts.admin')]
class EmployeeFace extends Component
{
    public Employee $employee;

    public bool $enabled = false;

    public ?string $message = null;

    public ?string $error = null;

    public function mount(Employee $employee): void
    {
        abort_unless(Auth::user()?->can(config('admin.gate')), 403);
        abort_unless(Navigation::allowsPermission('attendance_management'), 403);

        $this->employee = $employee;
        $this->enabled = app(FaceRecognitionManager::class)->isEnabled();
    }

    public function removeFace(FaceEnrollmentService $enrollments): void
    {
        $this->message = null;
        $this->error = null;

        try {
            $enrollments->remove($this->employee, Auth::user());
            $this->message = 'Face ID removed for ' . $this->employee->fullname . '.';
        } catch (Throwable $exception) {
            report($exception);
            $this->error = 'The Face ID could not be removed. Please try again.';
        }
    }

    public function render()
    {
        $profile = $this->employee->faceProfile()->first();

        return view('livewire.admin.attendance.employee-face', [
            'profile' => $profile,
        ])->title('Face ID · ' . $this->employee->fullname);
    }
}
