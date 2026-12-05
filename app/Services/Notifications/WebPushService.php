<?php

namespace App\Services\Notifications;

use App\Models\User;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

/**
 * Sends browser Push API notifications to a user's registered devices.
 */
class WebPushService
{
    public function isConfigured(): bool
    {
        return trim((string) config('webpush.public_key')) !== ''
            && trim((string) config('webpush.private_key')) !== '';
    }

    public function publicKey(): ?string
    {
        $key = trim((string) config('webpush.public_key'));

        return $key === '' ? null : $key;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function send(User $user, array $payload): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        $subscriptions = $user->pushSubscriptions()->get();

        if ($subscriptions->isEmpty()) {
            return;
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => (string) config('webpush.subject'),
                'publicKey' => (string) config('webpush.public_key'),
                'privateKey' => (string) config('webpush.private_key'),
            ],
        ]);

        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';

        foreach ($subscriptions as $record) {
            $subscription = Subscription::create([
                'endpoint' => $record->endpoint,
                'publicKey' => $record->public_key,
                'authToken' => $record->auth_token,
                'contentEncoding' => $record->content_encoding ?: 'aes128gcm',
            ]);

            try {
                $report = $webPush->sendOneNotification($subscription, $json, [
                    'TTL' => (int) config('webpush.ttl', 3600),
                ]);

                if ($report->isSubscriptionExpired()) {
                    $record->delete();
                }
            } catch (Throwable $exception) {
                report($exception);
                $record->delete();
            }
        }
    }
}
