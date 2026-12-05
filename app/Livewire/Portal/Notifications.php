<?php

namespace App\Livewire\Portal;

use App\Services\Notifications\WebPushService;
use Livewire\Component;

class Notifications extends Component
{
    public bool $open = false;

    public function toggle(): void
    {
        $this->open = ! $this->open;
    }

    public function markAllRead(): void
    {
        portal_user()?->unreadNotifications()->update(['read_at' => now()]);
    }

    public function markRead(string $notificationId): void
    {
        $notification = portal_user()?->notifications()->find($notificationId);

        if ($notification === null) {
            return;
        }

        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        if (is_string($url) && $url !== '') {
            $this->redirect($url, navigate: false);

            return;
        }

        $this->open = false;
    }

    public function render()
    {
        $user = portal_user();
        $webPush = app(WebPushService::class);

        return view('livewire.portal.notifications', [
            'notifications' => $user?->notifications()->latest()->limit(10)->get() ?? collect(),
            'unreadCount' => $user?->unreadNotifications()->count() ?? 0,
            'pushConfigured' => $webPush->isConfigured(),
        ]);
    }
}
