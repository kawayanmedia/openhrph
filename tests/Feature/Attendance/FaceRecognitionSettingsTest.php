<?php

use App\Livewire\Admin\Settings\FaceRecognition as FaceRecognitionSettings;
use App\Models\Company;
use App\Models\CompanyFaceRecognitionSetting;
use App\Models\User;
use App\Services\FaceRecognition\FaceRecognitionManager;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\FakeFaceRecognitionDriver;

uses(RefreshDatabase::class);

beforeEach(function () {
    FakeFaceRecognitionDriver::reset();

    config([
        'face-recognition.drivers.rekognition' => FakeFaceRecognitionDriver::class,
        'face-recognition.aws.access_key_id' => null,
        'face-recognition.aws.secret_access_key' => null,
    ]);

    $this->company = Company::factory()->create(['name' => 'Acme']);

    app(TenantContext::class)->set($this->company->id);

    $this->admin = User::factory()->forCompany($this->company)->create([
        'owner' => true,
        'name' => 'HR Admin',
        'email' => 'admin@example.com',
    ]);
});

it('saves company credentials encrypted at rest', function () {
    Livewire::actingAs($this->admin)
        ->test(FaceRecognitionSettings::class)
        ->set('enabled', true)
        ->set('driver', 'rekognition')
        ->set('region', 'ap-southeast-1')
        ->set('access_key_id', 'AKIATESTVALUE')
        ->set('secret_access_key', 'super-secret-value')
        ->set('collection_prefix', 'acme')
        ->set('match_threshold', 92)
        ->set('liveness_enabled', true)
        ->call('save')
        ->assertHasNoErrors();

    app(TenantContext::class)->set($this->company->id);

    $setting = CompanyFaceRecognitionSetting::query()->firstOrFail();

    expect($setting->enabled)->toBeTrue()
        ->and($setting->collection_prefix)->toBe('acme')
        ->and($setting->match_threshold)->toBe(92)
        ->and($setting->credentials['access_key_id'])->toBe('AKIATESTVALUE')
        ->and($setting->credentials['secret_access_key'])->toBe('super-secret-value');

    $raw = DB::table('company_face_recognition_settings')->value('credentials');

    expect($raw)->not->toContain('super-secret-value')
        ->and($raw)->not->toContain('AKIATESTVALUE');
});

it('stores generic credentials for a non-AWS driver', function () {
    config(['face-recognition.drivers.local' => FakeFaceRecognitionDriver::class]);

    Livewire::actingAs($this->admin)
        ->test(FaceRecognitionSettings::class)
        ->set('enabled', true)
        ->set('driver', 'local')
        ->set('credentials_json', '{"api_key":"local-secret"}')
        ->set('collection_prefix', 'acme-local')
        ->call('save')
        ->assertHasNoErrors();

    app(TenantContext::class)->set($this->company->id);

    $setting = CompanyFaceRecognitionSetting::query()->firstOrFail();

    expect($setting->driver)->toBe('local')
        ->and($setting->credentials)->toBe(['api_key' => 'local-secret']);

    $raw = DB::table('company_face_recognition_settings')->value('credentials');

    expect($raw)->not->toContain('local-secret');

    app(FaceRecognitionManager::class)->refresh();
    app(FaceRecognitionManager::class)->configuredDriver();

    expect(FakeFaceRecognitionDriver::$lastConfig['credentials'])
        ->toBe(['api_key' => 'local-secret']);
});

it('does not carry aws credentials over to another driver', function () {
    config(['face-recognition.drivers.local' => FakeFaceRecognitionDriver::class]);

    CompanyFaceRecognitionSetting::create([
        'company_id' => $this->company->id,
        'enabled' => true,
        'driver' => 'rekognition',
        'region' => 'ap-southeast-1',
        'credentials' => ['access_key_id' => 'old-key', 'secret_access_key' => 'old-secret'],
        'collection_prefix' => 'acme',
        'match_threshold' => 90,
    ]);

    Livewire::actingAs($this->admin)
        ->test(FaceRecognitionSettings::class)
        ->set('driver', 'local')
        ->call('save')
        ->assertHasNoErrors();

    app(TenantContext::class)->set($this->company->id);

    expect(CompanyFaceRecognitionSetting::query()->firstOrFail()->credentials)->toBeNull();
});

it('tests the provider connection with the saved driver', function () {
    CompanyFaceRecognitionSetting::create([
        'company_id' => $this->company->id,
        'enabled' => true,
        'driver' => 'rekognition',
        'region' => 'ap-southeast-1',
        'credentials' => ['access_key_id' => 'test-key', 'secret_access_key' => 'test-secret'],
        'use_default_credentials' => false,
        'collection_prefix' => 'acme',
        'match_threshold' => 90,
        'liveness_enabled' => true,
    ]);

    Livewire::actingAs($this->admin)
        ->test(FaceRecognitionSettings::class)
        ->call('testConnection')
        ->assertSet('connection_error', null);

    expect(FakeFaceRecognitionDriver::$collections)
        ->toContain('acme_company_' . $this->company->id);
});

it('requires provider credentials before enabling the feature', function () {
    Livewire::actingAs($this->admin)
        ->test(FaceRecognitionSettings::class)
        ->set('enabled', true)
        ->set('driver', 'rekognition')
        ->set('region', 'ap-southeast-1')
        ->set('access_key_id', '')
        ->set('secret_access_key', '')
        ->call('save')
        ->assertHasErrors('access_key_id');

    app(TenantContext::class)->set($this->company->id);

    expect(CompanyFaceRecognitionSetting::query()->count())->toBe(0);
});

it('renders the face recognition settings page', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.settings.face'))
        ->assertOk()
        ->assertSee('Face Recognition')
        ->assertSee('Save & test connection');
});
