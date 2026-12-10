<?php

namespace App\Livewire\Admin\Settings;

use App\Livewire\Admin\Support\Navigation;
use App\Models\CompanyFaceRecognitionSetting;
use App\Services\FaceRecognition\FaceRecognitionManager;
use App\Services\HrAudit;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('layouts.admin')]
class FaceRecognition extends Component
{
    public bool $enabled = false;

    public string $driver = 'rekognition';

    public string $original_driver = '';

    public string $region = '';

    public string $access_key_id = '';

    public string $secret_access_key = '';

    public string $session_token = '';

    public string $credentials_json = '';

    public bool $clear_credentials = false;

    public bool $has_stored_credentials = false;

    public bool $use_default_credentials = false;

    public string $collection_prefix = 'openhr';

    public int $match_threshold = 90;

    public bool $liveness_enabled = true;

    public string $options = '';

    public ?string $connection_message = null;

    public ?string $connection_error = null;

    public function mount(): void
    {
        abort_unless(Auth::user()?->can(config('admin.gate')), 403);
        abort_unless(Navigation::allowsPermission('attendance_settings'), 403);

        $this->loadSettings();
    }

    public function save(): void
    {
        if (! $this->persist()) {
            return;
        }

        session()->flash('admin.saved', 'Face recognition settings saved.');
    }

    public function testConnection(FaceRecognitionManager $manager): void
    {
        $this->connection_message = null;
        $this->connection_error = null;

        if (! $this->persist()) {
            return;
        }

        try {
            $manager->refresh();

            $driver = $manager->configuredDriver();
            $collection = $manager->collectionId();
            $driver->ensureCollection($collection);

            $this->connection_message = 'Connected successfully. Collection: ' . $collection;
        } catch (Throwable $exception) {
            report($exception);
            $this->connection_error = 'Connection failed: ' . $exception->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.admin.settings.face-recognition', [
            'drivers' => app(FaceRecognitionManager::class)->availableDrivers(),
            'collectionPreview' => $this->collectionPreview(),
            'envCredentials' => $this->envCredentialsExist(),
        ])->title('Face Recognition Settings');
    }

    private function persist(): bool
    {
        $this->validate([
            'driver' => ['required', 'string', Rule::in(array_keys(app(FaceRecognitionManager::class)->availableDrivers()))],
            'region' => ['nullable', 'string', 'max:64'],
            'access_key_id' => ['nullable', 'string', 'max:255'],
            'secret_access_key' => ['nullable', 'string', 'max:1024'],
            'session_token' => ['nullable', 'string', 'max:4096'],
            'credentials_json' => ['nullable', 'string', 'max:10000', $this->jsonRule('Driver credentials must be a JSON object.')],
            'collection_prefix' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'],
            'match_threshold' => ['required', 'integer', 'min:50', 'max:100'],
            'options' => ['nullable', 'string', 'max:10000', $this->jsonRule()],
        ]);

        if ($this->driver === 'rekognition' && trim($this->region) === '') {
            $this->addError('region', 'Enter the AWS region for Rekognition.');

            return false;
        }

        if ($this->driver !== 'rekognition'
            && trim($this->credentials_json) !== ''
            && $this->decodedCredentials() === null
        ) {
            $this->addError('credentials_json', 'Driver credentials must be a JSON object.');

            return false;
        }

        $setting = CompanyFaceRecognitionSetting::query()->first();
        $stored = (array) ($setting?->credentials ?? []);

        if ($this->clear_credentials) {
            $credentials = [];
        } elseif ($this->driver === 'rekognition') {
            $credentials = array_filter([
                'access_key_id' => trim($this->access_key_id) ?: ($stored['access_key_id'] ?? null),
                'secret_access_key' => trim($this->secret_access_key) ?: ($stored['secret_access_key'] ?? null),
                'session_token' => trim($this->session_token) ?: ($stored['session_token'] ?? null),
            ]);
        } else {
            $credentials = $this->credentials_json !== ''
                ? (array) $this->decodedCredentials()
                : ($this->driver === $this->original_driver ? $stored : []);
        }

        if ($this->enabled
            && $this->driver === 'rekognition'
            && ! $this->use_default_credentials
            && (empty($credentials['access_key_id']) || empty($credentials['secret_access_key']))
            && ! $this->envCredentialsExist()
        ) {
            $this->addError('access_key_id', 'Enter the provider access key, or use the default credential chain.');

            return false;
        }

        $setting ??= new CompanyFaceRecognitionSetting;
        $setting->fill([
            'enabled' => $this->enabled,
            'driver' => $this->driver,
            'region' => trim($this->region) ?: null,
            'credentials' => $credentials === [] ? null : $credentials,
            'use_default_credentials' => $this->use_default_credentials,
            'collection_prefix' => trim($this->collection_prefix),
            'match_threshold' => $this->match_threshold,
            'liveness_enabled' => $this->liveness_enabled,
            'options' => $this->decodedOptions(),
        ]);
        $setting->save();

        app(FaceRecognitionManager::class)->refresh();

        HrAudit::record(
            (int) (app(TenantContext::class)->id() ?? $setting->company_id),
            'face_settings_updated',
            null,
            'Face recognition settings updated',
            [
                'enabled' => $this->enabled,
                'driver' => $this->driver,
                'region' => $this->region,
                'use_default_credentials' => $this->use_default_credentials,
                'collection_prefix' => $this->collection_prefix,
                'match_threshold' => $this->match_threshold,
                'liveness_enabled' => $this->liveness_enabled,
                'credentials_saved' => $credentials !== [],
            ],
        );

        $this->has_stored_credentials = $credentials !== [];
        $this->original_driver = $this->driver;
        $this->clear_credentials = false;
        $this->access_key_id = '';
        $this->secret_access_key = '';
        $this->session_token = '';
        $this->credentials_json = '';

        return true;
    }

    private function loadSettings(): void
    {
        $setting = CompanyFaceRecognitionSetting::query()->first();

        $this->enabled = (bool) ($setting?->enabled ?? config('face-recognition.enabled', false));
        $this->driver = (string) ($setting?->driver ?? config('face-recognition.driver', 'rekognition'));
        $this->original_driver = $this->driver;
        $this->region = (string) ($setting?->region ?? config('face-recognition.aws.region', ''));
        $this->use_default_credentials = (bool) ($setting?->use_default_credentials
            ?? config('face-recognition.aws.use_default_credentials', false));
        $this->collection_prefix = (string) ($setting?->collection_prefix
            ?? config('face-recognition.collection_prefix', 'openhr'));
        $this->match_threshold = (int) ($setting?->match_threshold
            ?? config('face-recognition.match_threshold', 90));
        $this->liveness_enabled = (bool) ($setting?->liveness_enabled
            ?? config('face-recognition.liveness.enabled', true));
        $this->has_stored_credentials = ! empty($setting?->credentials);

        $options = (array) ($setting?->options ?? []);

        $this->options = $options === []
            ? ''
            : (string) json_encode($options, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $this->credentials_json = '';
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodedOptions(): ?array
    {
        $value = trim($this->options);

        if ($value === '') {
            return null;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodedCredentials(): ?array
    {
        $decoded = json_decode($this->credentials_json, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function jsonRule(string $message = 'Driver options must be valid JSON.'): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($message): void {
            $value = trim((string) $value);

            if ($value === '') {
                return;
            }

            json_decode($value, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $fail($message);
            }
        };
    }

    private function envCredentialsExist(): bool
    {
        return trim((string) config('face-recognition.aws.access_key_id', '')) !== ''
            && trim((string) config('face-recognition.aws.secret_access_key', '')) !== '';
    }

    private function collectionPreview(): string
    {
        $prefix = preg_replace('/[^a-zA-Z0-9_-]+/', '_', trim($this->collection_prefix)) ?: 'openhr';

        return $prefix . '_company_' . (app(TenantContext::class)->id() ?? 'default');
    }
}
