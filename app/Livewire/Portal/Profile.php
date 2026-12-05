<?php

namespace App\Livewire\Portal;

use App\Services\HrAudit;
use Livewire\Component;

class Profile extends Component
{
    public string $title = 'My Personal Information';

    public $employee;

    public ?string $res_address = '';

    public ?string $emergency_contact = '';

    public ?string $emergency_contact_no = '';

    public function mount(): void
    {
        $this->employee = portal_user()?->employee;

        abort_unless($this->employee !== null, 403);

        $this->res_address = (string) $this->employee->res_address;
        $this->emergency_contact = (string) $this->employee->emergency_contact;
        $this->emergency_contact_no = (string) $this->employee->emergency_contact_no;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'res_address' => ['nullable', 'string', 'max:200'],
            'emergency_contact' => ['nullable', 'string', 'max:32'],
            'emergency_contact_no' => ['nullable', 'string', 'max:32'],
        ]);

        $before = [
            'res_address' => $this->employee->res_address,
            'emergency_contact' => $this->employee->emergency_contact,
            'emergency_contact_no' => $this->employee->emergency_contact_no,
        ];

        $this->employee->forceFill($validated)->save();

        HrAudit::record(
            (int) $this->employee->company_id,
            'portal_profile_updated',
            (int) $this->employee->getKey(),
            'Employee self-service personal information update',
            ['before' => $before, 'after' => $validated],
        );

        session()->flash('status', 'Personal information updated.');
    }

    public function render()
    {
        return view('livewire.portal.profile')
            ->title($this->title)
            ->layout('layouts.portal');
    }
}
