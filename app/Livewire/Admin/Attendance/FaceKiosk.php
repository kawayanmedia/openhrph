<?php

namespace App\Livewire\Admin\Attendance;

use App\Livewire\Admin\Support\Navigation;
use App\Services\FaceRecognition\FaceRecognitionManager;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class FaceKiosk extends Component
{
    public bool $enabled = false;

    public string $companyName = '';

    public function mount(): void
    {
        abort_unless(Auth::user()?->can(config('admin.gate')), 403);
        abort_unless(Navigation::allowsPermission('attendance_management'), 403);

        $this->enabled = app(FaceRecognitionManager::class)->isEnabled();
        $this->companyName = (string) (app(TenantContext::class)->company()?->name ?? config('app.name'));
    }

    public function render()
    {
        return view('livewire.admin.attendance.face-kiosk')
            ->title('Face Kiosk');
    }
}
