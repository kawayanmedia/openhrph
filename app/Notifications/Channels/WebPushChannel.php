<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Services\Notifications\WebPushService;
use Illuminate\Notifications\Notification;

class WebPushChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User || ! method_exists($notification, 'toWebPush')) {
            return;
        }

        app(WebPushService::class)->send($notifiable, $notification->toWebPush($notifiable));
    }
}
