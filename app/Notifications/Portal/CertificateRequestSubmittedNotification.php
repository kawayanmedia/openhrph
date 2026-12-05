<?php

namespace App\Notifications\Portal;

use App\Models\EmploymentCertificateRequest;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CertificateRequestSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(public EmploymentCertificateRequest $request) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', WebPushChannel::class];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $employee = trim(($this->request->employee?->first_name ?? '').' '.($this->request->employee?->last_name ?? ''));

        return [
            'title' => 'Certificate request',
            'message' => $employee.' requested a '.$this->request->typeLabel().'.',
            'certificate_request_id' => $this->request->getKey(),
            'url' => route('admin.document-requests'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function toWebPush(object $notifiable): array
    {
        return [
            'title' => 'Certificate request',
            'body' => $this->toArray($notifiable)['message'],
            'url' => route('admin.document-requests'),
            'tag' => 'certificate-request-'.$this->request->getKey(),
        ];
    }
}
