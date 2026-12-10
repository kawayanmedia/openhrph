<?php

namespace App\Services\FaceRecognition;

use App\Models\CompanyFaceRecognitionSetting;
use App\Services\FaceRecognition\Contracts\FaceRecognitionDriver;
use App\Services\FaceRecognition\Exceptions\NotConfiguredException;
use App\Support\Tenancy\TenantContext;

/**
 * Resolves the active company's face recognition configuration and driver.
 *
 * Company rows are tenant scoped, so this service must be scoped (not a
 * singleton) to stay safe under Octane. Secrets only leave this class through
 * the driver configuration array.
 */
final class FaceRecognitionManager
{
    private bool $loaded = false;

    private ?CompanyFaceRecognitionSetting $settings = null;

    private ?FaceRecognitionDriver $driver = null;

    public function __construct(private readonly TenantContext $tenant) {}

    public function settings(): ?CompanyFaceRecognitionSetting
    {
        if (! $this->loaded) {
            $this->loaded = true;
            $this->settings = $this->tenant->has()
                ? CompanyFaceRecognitionSetting::query()->first()
                : null;
        }

        return $this->settings;
    }

    public function refresh(): void
    {
        $this->loaded = false;
        $this->settings = null;
        $this->driver = null;
    }

    public function isEnabled(): bool
    {
        if (! $this->enabledSwitch()) {
            return false;
        }

        try {
            $this->driverConfig();
        } catch (NotConfiguredException) {
            return false;
        }

        return true;
    }

    public function enabledSwitch(): bool
    {
        return (bool) ($this->settings()?->enabled ?? config('face-recognition.enabled', false));
    }

    public function driverName(): string
    {
        return (string) ($this->settings()?->driver ?? config('face-recognition.driver', 'rekognition'));
    }

    public function livenessEnabled(): bool
    {
        return (bool) ($this->settings()?->liveness_enabled ?? config('face-recognition.liveness.enabled', true));
    }

    public function threshold(): float
    {
        $threshold = (float) ($this->settings()?->match_threshold ?? config('face-recognition.match_threshold', 90));

        return max(50.0, min(100.0, $threshold));
    }

    public function collectionId(): string
    {
        $prefix = (string) ($this->settings()?->collection_prefix
            ?: config('face-recognition.collection_prefix', 'openhr'));

        $prefix = preg_replace('/[^a-zA-Z0-9_-]+/', '_', trim($prefix)) ?: 'openhr';

        return $prefix . '_company_' . ($this->tenant->id() ?? 'default');
    }

    public function driver(): FaceRecognitionDriver
    {
        if (! $this->enabledSwitch()) {
            throw NotConfiguredException::disabled();
        }

        return $this->configuredDriver();
    }

    /**
     * Build the driver without requiring the company switch, so the settings
     * screen can test credentials before enabling the feature.
     */
    public function configuredDriver(): FaceRecognitionDriver
    {
        if ($this->driver !== null) {
            return $this->driver;
        }

        $name = $this->driverName();
        $class = (string) (config('face-recognition.drivers.' . $name) ?? '');

        if ($class === '' || ! class_exists($class)) {
            throw NotConfiguredException::missingDriver($name);
        }

        return $this->driver = app()->make($class, ['config' => $this->driverConfig()]);
    }

    /**
     * The provider configuration handed to the driver. Never log this array.
     *
     * @return array<string, mixed>
     */
    public function driverConfig(): array
    {
        $aws = (array) config('face-recognition.aws', []);
        $stored = (array) ($this->settings()?->credentials ?? []);
        $useDefault = (bool) ($this->settings()?->use_default_credentials
            ?? $aws['use_default_credentials'] ?? false);

        $accessKey = (string) ($stored['access_key_id'] ?? $aws['access_key_id'] ?? '');
        $secretKey = (string) ($stored['secret_access_key'] ?? $aws['secret_access_key'] ?? '');
        $sessionToken = (string) ($stored['session_token'] ?? $aws['session_token'] ?? '');
        $region = (string) ($this->settings()?->region ?: $aws['region'] ?? '');

        if ($this->driverName() === 'rekognition') {
            if (! $useDefault && ($accessKey === '' || $secretKey === '')) {
                throw NotConfiguredException::missingCredentials();
            }

            if ($region === '') {
                throw NotConfiguredException::missingCredentials();
            }
        }

        if ($useDefault) {
            $credentials = null;
        } elseif ($this->driverName() === 'rekognition') {
            $credentials = array_filter([
                'key' => $accessKey,
                'secret' => $secretKey,
                'token' => $sessionToken !== '' ? $sessionToken : null,
            ]);
        } else {
            $credentials = $stored === [] ? null : $stored;
        }

        return [
            'region' => $region,
            'credentials' => $credentials,
            'use_default_credentials' => $useDefault,
            'options' => array_replace(
                (array) ($aws['options'] ?? []),
                (array) ($this->settings()?->options ?? []),
            ),
            'collection_id' => $this->collectionId(),
            'liveness' => (array) config('face-recognition.liveness', []),
            'image' => (array) config('face-recognition.image', []),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function availableDrivers(): array
    {
        return collect((array) config('face-recognition.drivers', []))
            ->keys()
            ->mapWithKeys(fn (string $driver): array => [$driver => str($driver)->headline()->toString()])
            ->all();
    }
}
