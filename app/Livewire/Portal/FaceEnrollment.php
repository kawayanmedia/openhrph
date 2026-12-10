<?php

namespace App\Livewire\Portal;

use App\Models\Employee;
use App\Services\FaceRecognition\FaceRecognitionManager;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.portal')]
class FaceEnrollment extends Component
{
    public bool $enabled = false;

    public function mount(): void
    {
        abort_unless($this->employee() !== null, 403);

        $this->enabled = app(FaceRecognitionManager::class)->isEnabled();
    }

    public function render()
    {
        $employee = $this->employee();

        return view('livewire.portal.face-enrollment', [
            'employee' => $employee,
            'enabled' => $this->enabled,
            'profile' => $employee?->faceProfile()->first(),
        ])->title('My Face ID');
    }

    private function employee(): ?Employee
    {
        return portal_user()?->employee;
    }
}
