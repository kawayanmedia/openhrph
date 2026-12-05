<?php

namespace App\Livewire\Portal;

use App\Models\EmploymentCertificateRequest;
use App\Services\Notifications\PortalNotifier;
use Livewire\Component;

class Certificates extends Component
{
    public string $title = 'My Certificates';

    public $employee;

    public string $type = EmploymentCertificateRequest::TYPE_COE;

    public string $purpose = '';

    public $requests;

    /**
     * @var array<string, string>
     */
    public array $types = EmploymentCertificateRequest::TYPES;

    public function mount(): void
    {
        $this->employee = portal_user()?->employee;

        abort_unless($this->employee !== null, 403);

        $this->load();
    }

    public function submit(PortalNotifier $notifier): void
    {
        $validated = $this->validate([
            'type' => ['required', 'in:'.implode(',', array_keys(EmploymentCertificateRequest::TYPES))],
            'purpose' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $duplicate = EmploymentCertificateRequest::query()
            ->where('employee_id', $this->employee->getKey())
            ->where('type', $validated['type'])
            ->pending()
            ->exists();

        if ($duplicate) {
            $this->addError('type', 'You already have a pending request for this certificate.');

            return;
        }

        $request = EmploymentCertificateRequest::create([
            'company_id' => $this->employee->company_id,
            'employee_id' => $this->employee->getKey(),
            'requested_by' => portal_user()?->getKey(),
            'type' => $validated['type'],
            'purpose' => $validated['purpose'],
            'status' => EmploymentCertificateRequest::STATUS_PENDING,
        ]);

        $notifier->certificateRequestSubmitted($request);

        $this->reset('purpose');
        $this->type = EmploymentCertificateRequest::TYPE_COE;
        $this->load();

        session()->flash('status', 'Certificate request submitted. HR will review it shortly.');
    }

    protected function load(): void
    {
        $this->requests = EmploymentCertificateRequest::query()
            ->with(['decidedBy'])
            ->where('employee_id', $this->employee->getKey())
            ->latest()
            ->get();
    }

    public function render()
    {
        return view('livewire.portal.certificates')
            ->title($this->title)
            ->layout('layouts.portal');
    }
}
