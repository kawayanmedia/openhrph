<?php

namespace App\Services\Notifications;

use App\Models\EmploymentCertificateRequest;
use App\Models\User;
use App\Notifications\Portal\CertificateRequestDecidedNotification;
use App\Notifications\Portal\CertificateRequestSubmittedNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;

class PortalNotifier
{
    public function certificateRequestSubmitted(EmploymentCertificateRequest $request): void
    {
        $recipients = User::query()
            ->whereHas('companies', fn ($query) => $query->where('companies.id', $request->company_id))
            ->get()
            ->filter(fn (User $user): bool => Gate::forUser($user)->allows(config('admin.gate')));

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new CertificateRequestSubmittedNotification($request));
        }
    }

    public function certificateRequestDecided(EmploymentCertificateRequest $request): void
    {
        $request->requestedBy?->notify(new CertificateRequestDecidedNotification($request));
    }
}
