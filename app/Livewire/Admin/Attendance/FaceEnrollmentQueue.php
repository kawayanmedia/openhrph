<?php

namespace App\Livewire\Admin\Attendance;

use App\Livewire\Admin\Support\Navigation;
use App\Models\EmployeeFaceProfile;
use App\Services\Attendance\FaceEnrollmentService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use RuntimeException;
use Throwable;

#[Layout('layouts.admin')]
class FaceEnrollmentQueue extends Component
{
    public ?string $message = null;

    public ?string $error = null;

    public string $reason = '';

    public function mount(): void
    {
        abort_unless(Auth::user()?->can(config('admin.gate')), 403);
        abort_unless(Navigation::allowsPermission('attendance_management'), 403);
    }

    public function approve(int $profileId, FaceEnrollmentService $enrollments): void
    {
        $this->resetFeedback();

        try {
            $profile = $this->profile($profileId);
            $enrollments->approve($profile, Auth::user());
            $this->message = 'Face ID approved for ' . $profile->employee?->fullname . '.';
        } catch (Throwable $exception) {
            report($exception);
            $this->error = 'The Face ID could not be approved: ' . $exception->getMessage();
        }
    }

    public function reject(int $profileId, FaceEnrollmentService $enrollments): void
    {
        $this->resetFeedback();

        $this->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $profile = $this->profile($profileId);
            $enrollments->reject($profile, $this->reason, Auth::user());
            $this->message = 'Face ID rejected for ' . $profile->employee?->fullname . '.';
            $this->reason = '';
        } catch (Throwable $exception) {
            report($exception);
            $this->error = 'The Face ID could not be rejected: ' . $exception->getMessage();
        }
    }

    public function remove(int $profileId, FaceEnrollmentService $enrollments): void
    {
        $this->resetFeedback();

        try {
            $profile = $this->profile($profileId);

            if ($profile->employee === null) {
                throw new RuntimeException('The employee record is missing.');
            }

            $enrollments->remove($profile->employee, Auth::user());
            $this->message = 'Face ID revoked for ' . $profile->employee->fullname . '.';
        } catch (Throwable $exception) {
            report($exception);
            $this->error = 'The Face ID could not be revoked. Please try again.';
        }
    }

    public function render()
    {
        return view('livewire.admin.attendance.face-enrollment-queue', [
            'pending' => $this->profiles(EmployeeFaceProfile::STATUS_PENDING),
            'approved' => $this->profiles(EmployeeFaceProfile::STATUS_APPROVED),
        ])->title('Face Enrollments');
    }

    /**
     * @return Collection<int, EmployeeFaceProfile>
     */
    private function profiles(string $status): Collection
    {
        return EmployeeFaceProfile::query()
            ->with(['employee', 'approvedBy'])
            ->where('status', $status)
            ->orderByDesc($status === EmployeeFaceProfile::STATUS_PENDING ? 'submitted_at' : 'approved_at')
            ->limit(100)
            ->get();
    }

    private function profile(int $profileId): EmployeeFaceProfile
    {
        return EmployeeFaceProfile::query()
            ->with('employee')
            ->findOrFail($profileId);
    }

    private function resetFeedback(): void
    {
        $this->message = null;
        $this->error = null;
    }
}
