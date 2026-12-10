<?php

namespace App\Services\FaceRecognition;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Issues short-lived, single-use challenge tokens for liveness capture.
 *
 * The token is HMAC signed so the browser cannot change the action list or the
 * employee it was issued for. The nonce is stored in the cache once and pulled
 * on verification, which also prevents a captured scan request from being
 * replayed.
 */
final class ChallengeService
{
    public const PURPOSE_KIOSK = 'kiosk';

    public const PURPOSE_SELF_PUNCH = 'self_punch';

    public const PURPOSE_SELF_ENROLL = 'self_enroll';

    public const PURPOSE_ADMIN_ENROLL = 'admin_enroll';

    /**
     * @return array{token: string, actions: array<int, string>, expires_in: int}
     */
    public function issue(string $purpose, int $companyId, ?int $employeeId = null): array
    {
        $ttl = max(30, (int) config('face-recognition.challenge.ttl', 120));
        $manager = app(FaceRecognitionManager::class);
        $actions = $manager->livenessEnabled() ? $this->randomActions() : [];

        $payload = [
            'v' => 1,
            'purpose' => $purpose,
            'company_id' => $companyId,
            'employee_id' => $employeeId,
            'actions' => $actions,
            'nonce' => (string) Str::uuid(),
            'exp' => now()->addSeconds($ttl)->getTimestamp(),
        ];

        $json = json_encode($payload, JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $json, (string) config('app.key'));

        Cache::put($this->cacheKey($payload['nonce']), true, $ttl);

        return [
            'token' => $this->base64UrlEncode($json) . '.' . $signature,
            'actions' => $actions,
            'expires_in' => $ttl,
        ];
    }

    /**
     * @return array{purpose: string, company_id: int, employee_id: int|null, actions: array<int, string>}
     */
    public function verify(string $token, string $purpose, int $companyId): array
    {
        [$encoded, $signature] = array_pad(explode('.', $token, 2), 2, '');

        if ($encoded === '' || $signature === '') {
            throw new InvalidArgumentException('The face challenge is invalid. Please try again.');
        }

        $json = $this->base64UrlDecode($encoded);
        $expected = hash_hmac('sha256', $json, (string) config('app.key'));

        if (! hash_equals($expected, $signature)) {
            throw new InvalidArgumentException('The face challenge is invalid. Please try again.');
        }

        $payload = json_decode($json, true);

        if (! is_array($payload) || ($payload['v'] ?? null) !== 1) {
            throw new InvalidArgumentException('The face challenge is invalid. Please try again.');
        }

        if ((int) ($payload['exp'] ?? 0) < now()->getTimestamp()) {
            throw new InvalidArgumentException('The face challenge expired. Please try again.');
        }

        if (($payload['purpose'] ?? null) !== $purpose || (int) ($payload['company_id'] ?? 0) !== $companyId) {
            throw new InvalidArgumentException('The face challenge is invalid. Please try again.');
        }

        $nonce = (string) ($payload['nonce'] ?? '');

        if ($nonce === '' || ! Cache::pull($this->cacheKey($nonce))) {
            throw new InvalidArgumentException('The face challenge was already used or expired. Please try again.');
        }

        return [
            'purpose' => $purpose,
            'company_id' => $companyId,
            'employee_id' => isset($payload['employee_id']) ? (int) $payload['employee_id'] : null,
            'actions' => array_values(array_map('strval', (array) ($payload['actions'] ?? []))),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function randomActions(): array
    {
        $pool = array_values(array_filter(
            (array) config('face-recognition.liveness.actions', ['blink', 'turn_left', 'turn_right']),
            fn (mixed $action): bool => is_string($action) && $action !== '',
        ));

        if ($pool === []) {
            return [];
        }

        $count = min(
            max(1, (int) config('face-recognition.liveness.actions_per_challenge', 2)),
            count($pool),
        );

        $keys = (array) array_rand($pool, $count);
        $actions = array_map(fn (int|string $key): string => $pool[(int) $key], $keys);
        shuffle($actions);

        return $actions;
    }

    private function cacheKey(string $nonce): string
    {
        return 'face-challenge:' . $nonce;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): string
    {
        $padding = strlen($value) % 4;

        if ($padding > 0) {
            $value .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        if ($decoded === false) {
            throw new InvalidArgumentException('The face challenge is invalid. Please try again.');
        }

        return $decoded;
    }
}
