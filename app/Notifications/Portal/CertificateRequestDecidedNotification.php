<?php

namespace App\Notifications\Portal;

use App\Models\EmploymentCertificateRequest;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CertificateRequestDecidedNotification extends Notification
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
        $approved = $this->request->isApproved();

        return [
            'title' => $approved ? 'Certificate approved' : 'Certificate request rejected',
            'message' => $approved
                ? 'Your '.$this->request->typeLabel().' is ready to download.'
                : 'Your '.$this->request->typeLabel().' request was rejected.'.($this->request->rejection_reason ? ' '.$this->request->rejection_reason : ''),
            'certificate_request_id' => $this->request->getKey(),
            'url' => route('portal.certificates'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function toWebPush(object $notifiable): array
    {
        return [
            'title' => $this->toArray($notifiable)['title'],
            'body' => $this->toArray($notifiable)['message'],
            'url' => route('portal.certificates'),
            'tag' => 'certificate-request-'.$this->request->getKey(),
        ];
    }
}
