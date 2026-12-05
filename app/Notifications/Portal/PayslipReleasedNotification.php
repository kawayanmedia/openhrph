<?php

namespace App\Notifications\Portal;

use App\Models\PayrollDetail;
use App\Notifications\Channels\WebPushChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PayslipReleasedNotification extends Notification
{
    use Queueable;

    public function __construct(public PayrollDetail $detail) {}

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
        $message = 'A new payslip is available for '
            .($this->detail->payroll?->date_from?->toFormattedDateString() ?? 'the latest period')
            .'.';

        return [
            'title' => 'Payslip available',
            'message' => $message,
            'payroll_detail_id' => $this->detail->getKey(),
            'url' => route('portal.payslips'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function toWebPush(object $notifiable): array
    {
        return [
            'title' => 'Payslip available',
            'body' => $this->toArray($notifiable)['message'],
            'url' => route('portal.payslips'),
            'tag' => 'payslip-'.$this->detail->getKey(),
        ];
    }
}
