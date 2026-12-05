<?php

namespace App\Livewire\Admin;

use App\Models\EmploymentCertificateRequest;
use App\Services\Notifications\PortalNotifier;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class DocumentRequests extends Component
{
    public ?int $activeRequestId = null;

    public string $statusFilter = EmploymentCertificateRequest::STATUS_PENDING;

    public string $notes = '';

    public string $rejectionReason = '';

    public function mount(): void
    {
        abort_unless(Auth::user()?->can(config('admin.gate')), 403);
    }

    public function select(int $requestId): void
    {
        $this->activeRequestId = $requestId;
        $this->notes = '';
        $this->rejectionReason = '';
    }

    public function clearSelection(): void
    {
        $this->activeRequestId = null;
        $this->notes = '';
        $this->rejectionReason = '';
    }

    public function approve(PortalNotifier $notifier): void
    {
        $request = $this->activeRequest();

        if ($request->status !== EmploymentCertificateRequest::STATUS_PENDING) {
            $this->addError('status', 'Only a pending request can be approved.');

            return;
        }

        $request->forceFill([
            'status' => EmploymentCertificateRequest::STATUS_APPROVED,
            'decided_by' => Auth::id(),
            'decided_at' => now(),
            'certificate_number' => $this->certificateNumber($request),
            'issued_at' => now()->toDateString(),
            'notes' => $this->notes !== '' ? $this->notes : $request->notes,
            'rejection_reason' => null,
        ])->save();

        $notifier->certificateRequestDecided($request->refresh());

        session()->flash('admin.saved', 'Certificate approved and issued.');

        $this->clearSelection();
    }

    public function reject(PortalNotifier $notifier): void
    {
        $request = $this->activeRequest();

        if ($request->status !== EmploymentCertificateRequest::STATUS_PENDING) {
            $this->addError('status', 'Only a pending request can be rejected.');

            return;
        }

        $validated = $this->validate([
            'rejectionReason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $request->forceFill([
            'status' => EmploymentCertificateRequest::STATUS_REJECTED,
            'decided_by' => Auth::id(),
            'decided_at' => now(),
            'rejection_reason' => $validated['rejectionReason'],
            'notes' => $this->notes !== '' ? $this->notes : $request->notes,
        ])->save();

        $notifier->certificateRequestDecided($request->refresh());

        session()->flash('admin.saved', 'Certificate request rejected.');

        $this->clearSelection();
    }

    protected function activeRequest(): EmploymentCertificateRequest
    {
        return EmploymentCertificateRequest::query()->findOrFail($this->activeRequestId ?? 0);
    }

    protected function certificateNumber(EmploymentCertificateRequest $request): string
    {
        $prefix = match ($request->type) {
            EmploymentCertificateRequest::TYPE_COMPENSATION => 'COC',
            EmploymentCertificateRequest::TYPE_COE_WITH_COMPENSATION => 'COEC',
            default => 'COE',
        };

        return sprintf('%s-%s-%05d', $prefix, now()->format('Y'), $request->getKey());
    }

    public function render()
    {
        $requests = EmploymentCertificateRequest::query()
            ->with(['employee.department', 'employee.office', 'decidedBy', 'requestedBy'])
            ->when(
                $this->statusFilter !== 'all',
                fn ($query) => $query->where('status', $this->statusFilter),
            )
            ->latest()
            ->get();

        return view('livewire.admin.document-requests', [
            'requests' => $requests,
            'activeRequest' => $this->activeRequestId === null ? null : $this->activeRequest(),
        ])->title('Certificate Requests');
    }
}
