<?php

use App\Livewire\Portal\Timesheets\TimesheetPunch;
use App\Models\Company;
use App\Models\CompanyFaceRecognitionSetting;
use App\Models\Employee;
use App\Models\EmployeeFaceProfile;
use App\Models\Timesheet;
use App\Models\User;
use App\Services\Attendance\FaceEnrollmentService;
use App\Services\FaceRecognition\Data\FaceMatch;
use App\Services\FaceRecognition\Data\LivenessResult;
use App\Services\FaceRecognition\FaceRecognitionManager;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Support\FaceTestImages;
use Tests\Support\FakeFaceRecognitionDriver;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-11 08:15:00');

    FakeFaceRecognitionDriver::reset();

    config([
        'face-recognition.drivers.rekognition' => FakeFaceRecognitionDriver::class,
        'face-recognition.enabled' => true,
    ]);

    $this->company = Company::factory()->create(['name' => 'Acme']);

    app(TenantContext::class)->set($this->company->id);

    $this->employee = Employee::factory()->create([
        'company_id' => $this->company->id,
        'employee_number' => 'E-0001',
        'biometric_id' => 101,
        'first_name' => 'Ana',
        'last_name' => 'Cruz',
    ]);

    $this->otherEmployee = Employee::factory()->create([
        'company_id' => $this->company->id,
        'employee_number' => 'E-0002',
        'biometric_id' => 102,
        'first_name' => 'Ben',
        'last_name' => 'Reyes',
    ]);

    $this->admin = User::factory()->forCompany($this->company)->create([
        'owner' => true,
        'name' => 'HR Admin',
        'email' => 'admin@example.com',
    ]);

    $this->portalUser = User::factory()->forCompany($this->company)->create([
        'employee_id' => $this->employee->id,
        'name' => 'Ana Cruz',
        'email' => 'ana@example.com',
    ]);

    $this->settings = CompanyFaceRecognitionSetting::create([
        'company_id' => $this->company->id,
        'enabled' => true,
        'driver' => 'rekognition',
        'region' => 'ap-southeast-1',
        'credentials' => ['access_key_id' => 'test-key', 'secret_access_key' => 'test-secret'],
        'use_default_credentials' => false,
        'collection_prefix' => 'test',
        'match_threshold' => 90,
        'liveness_enabled' => false,
    ]);

    app(FaceRecognitionManager::class)->refresh();
});

afterEach(function () {
    Carbon::setTestNow();
});

function approveFaceFor(Employee $employee, ?string $faceId = null): EmployeeFaceProfile
{
    return EmployeeFaceProfile::create([
        'company_id' => $employee->company_id,
        'employee_id' => $employee->id,
        'status' => EmployeeFaceProfile::STATUS_APPROVED,
        'face_id' => $faceId ?? 'face-' . $employee->id,
        'source' => EmployeeFaceProfile::SOURCE_ADMIN,
        'submitted_at' => now(),
        'approved_at' => now(),
    ]);
}

function matchFor(Employee $employee, ?string $faceId = null): FaceMatch
{
    return new FaceMatch($faceId ?? 'face-' . $employee->id, (string) $employee->id, 99.5);
}

function kioskChallenge($test): array
{
    return $test->actingAs($test->admin)
        ->postJson(route('admin.face-kiosk.challenge'))
        ->assertOk()
        ->json();
}

it('records a time in from the face kiosk', function () {
    approveFaceFor($this->employee);
    FakeFaceRecognitionDriver::$nextMatch = matchFor($this->employee);

    $challenge = kioskChallenge($this);

    $response = $this->actingAs($this->admin)->postJson(route('admin.face-kiosk.scan'), [
        'token' => $challenge['token'],
        'image' => FaceTestImages::jpegDataUrl(),
    ]);

    $response->assertOk()->assertJson([
        'ok' => true,
        'code' => 'recorded',
        'employee' => ['name' => 'Ana Cruz'],
        'punch' => ['direction' => 'in'],
    ]);

    app(TenantContext::class)->set($this->company->id);

    $timesheet = Timesheet::query()->firstOrFail();

    expect($timesheet->logs)->toHaveCount(1)
        ->and($timesheet->logs[0]['source'])->toBe('face_kiosk')
        ->and($timesheet->logs[0]['log_type'])->toBe(0)
        ->and($timesheet->am_login)->toBe('08:15');
});

it('alternates the kiosk punch between time in and time out', function () {
    approveFaceFor($this->employee);
    FakeFaceRecognitionDriver::$nextMatch = matchFor($this->employee);

    $first = kioskChallenge($this);

    $this->actingAs($this->admin)->postJson(route('admin.face-kiosk.scan'), [
        'token' => $first['token'],
        'image' => FaceTestImages::jpegDataUrl(),
    ])->assertOk()->assertJson(['ok' => true, 'punch' => ['direction' => 'in']]);

    Carbon::setTestNow('2026-12-11 17:05:00');

    $second = kioskChallenge($this);

    $this->actingAs($this->admin)->postJson(route('admin.face-kiosk.scan'), [
        'token' => $second['token'],
        'image' => FaceTestImages::jpegDataUrl(),
    ])->assertOk()->assertJson(['ok' => true, 'punch' => ['direction' => 'out']]);

    app(TenantContext::class)->set($this->company->id);

    $timesheet = Timesheet::query()->firstOrFail();

    expect($timesheet->logs)->toHaveCount(2)
        ->and($timesheet->logs[1]['log_type'])->toBe(1)
        ->and($timesheet->pm_logout)->toBe('17:05');
});

it('refuses a face punch on a locked timesheet', function () {
    approveFaceFor($this->employee);
    FakeFaceRecognitionDriver::$nextMatch = matchFor($this->employee);

    Timesheet::factory()->create([
        'company_id' => $this->company->id,
        'employee_id' => $this->employee->id,
        'employee_number' => $this->employee->employee_number,
        'log_date' => '2026-12-11',
        'day_type' => Timesheet::REGULAR_DAY,
        'day_rate_code' => Timesheet::REGULAR_DAY,
        'is_locked' => true,
    ]);

    $challenge = kioskChallenge($this);

    $this->actingAs($this->admin)->postJson(route('admin.face-kiosk.scan'), [
        'token' => $challenge['token'],
        'image' => FaceTestImages::jpegDataUrl(),
    ])->assertOk()->assertJson(['ok' => false, 'code' => 'locked']);

    app(TenantContext::class)->set($this->company->id);

    expect(Timesheet::query()->firstOrFail()->logs)->toBeNull();
});

it('does not record a punch when the face is not recognised', function () {
    approveFaceFor($this->employee);
    FakeFaceRecognitionDriver::$nextMatch = null;

    $challenge = kioskChallenge($this);

    $this->actingAs($this->admin)->postJson(route('admin.face-kiosk.scan'), [
        'token' => $challenge['token'],
        'image' => FaceTestImages::jpegDataUrl(),
    ])->assertOk()->assertJson(['ok' => false, 'code' => 'no_match']);

    app(TenantContext::class)->set($this->company->id);

    expect(Timesheet::query()->count())->toBe(0);
});

it('rejects a face that is not approved even if the provider matches it', function () {
    EmployeeFaceProfile::create([
        'company_id' => $this->company->id,
        'employee_id' => $this->employee->id,
        'status' => EmployeeFaceProfile::STATUS_PENDING,
        'source' => EmployeeFaceProfile::SOURCE_SELF,
        'submitted_at' => now(),
    ]);

    FakeFaceRecognitionDriver::$nextMatch = matchFor($this->employee);

    $challenge = kioskChallenge($this);

    $this->actingAs($this->admin)->postJson(route('admin.face-kiosk.scan'), [
        'token' => $challenge['token'],
        'image' => FaceTestImages::jpegDataUrl(),
    ])->assertOk()->assertJson(['ok' => false, 'code' => 'no_match']);

    app(TenantContext::class)->set($this->company->id);

    expect(Timesheet::query()->count())->toBe(0);
});

it('rejects liveness frames that do not pass', function () {
    $this->settings->forceFill(['liveness_enabled' => true])->save();
    app(FaceRecognitionManager::class)->refresh();

    approveFaceFor($this->employee);
    FakeFaceRecognitionDriver::$nextMatch = matchFor($this->employee);
    FakeFaceRecognitionDriver::$nextLiveness = LivenessResult::fail('liveness_failed', ['blink' => false]);

    $challenge = kioskChallenge($this);

    expect($challenge['actions'])->not->toBeEmpty();

    $frames = collect($challenge['actions'])
        ->mapWithKeys(fn (array $action): array => [$action['key'] => [FaceTestImages::jpegDataUrl()]])
        ->all();

    $this->actingAs($this->admin)->postJson(route('admin.face-kiosk.scan'), [
        'token' => $challenge['token'],
        'frames' => $frames,
        'image' => FaceTestImages::jpegDataUrl(),
    ])->assertStatus(422)->assertJson(['ok' => false, 'code' => 'liveness_failed']);

    app(TenantContext::class)->set($this->company->id);

    expect(Timesheet::query()->count())->toBe(0);
});

it('does not allow a challenge token to be reused', function () {
    approveFaceFor($this->employee);
    FakeFaceRecognitionDriver::$nextMatch = matchFor($this->employee);

    $challenge = kioskChallenge($this);
    $payload = [
        'token' => $challenge['token'],
        'image' => FaceTestImages::jpegDataUrl(),
    ];

    $this->actingAs($this->admin)->postJson(route('admin.face-kiosk.scan'), $payload)->assertOk();

    $this->actingAs($this->admin)->postJson(route('admin.face-kiosk.scan'), $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors('token');
});

it('rejects self punches for another employee face', function () {
    approveFaceFor($this->employee);
    approveFaceFor($this->otherEmployee);
    FakeFaceRecognitionDriver::$nextMatch = matchFor($this->otherEmployee);

    $challenge = $this->actingAs($this->portalUser, 'portal')
        ->postJson(route('portal.face.challenge'), ['purpose' => 'punch'])
        ->assertOk()
        ->json();

    $this->actingAs($this->portalUser, 'portal')
        ->postJson(route('portal.timesheet.face-punch'), [
            'token' => $challenge['token'],
            'image' => FaceTestImages::jpegDataUrl(),
        ])
        ->assertOk()
        ->assertJson(['ok' => false, 'code' => 'wrong_employee']);

    app(TenantContext::class)->set($this->company->id);

    expect(Timesheet::query()->count())->toBe(0);
});

it('records a self punch from the portal', function () {
    approveFaceFor($this->employee);
    FakeFaceRecognitionDriver::$nextMatch = matchFor($this->employee);

    $challenge = $this->actingAs($this->portalUser, 'portal')
        ->postJson(route('portal.face.challenge'), ['purpose' => 'punch'])
        ->assertOk()
        ->json();

    $this->actingAs($this->portalUser, 'portal')
        ->postJson(route('portal.timesheet.face-punch'), [
            'token' => $challenge['token'],
            'image' => FaceTestImages::jpegDataUrl(),
        ])
        ->assertOk()
        ->assertJson(['ok' => true, 'code' => 'recorded']);

    app(TenantContext::class)->set($this->company->id);

    $timesheet = Timesheet::query()->firstOrFail();

    expect($timesheet->logs[0]['source'])->toBe('face_portal');
});

it('returns not configured when the company disables face recognition', function () {
    $this->settings->forceFill(['enabled' => false])->save();
    app(FaceRecognitionManager::class)->refresh();

    $this->actingAs($this->admin)
        ->postJson(route('admin.face-kiosk.challenge'))
        ->assertStatus(422)
        ->assertJson(['ok' => false, 'code' => 'not_configured']);
});

it('enrols an employee from the admin page and mirrors the provider face id', function () {
    FakeFaceRecognitionDriver::$nextMatch = null;

    $challenge = $this->actingAs($this->admin)
        ->postJson(route('admin.employee.face.challenge', ['employee' => $this->employee]))
        ->assertOk()
        ->json();

    $this->actingAs($this->admin)
        ->postJson(route('admin.employee.face.enroll', ['employee' => $this->employee]), [
            'token' => $challenge['token'],
            'image' => FaceTestImages::jpegDataUrl(),
        ])
        ->assertOk()
        ->assertJson(['ok' => true, 'code' => 'approved']);

    app(TenantContext::class)->set($this->company->id);

    $profile = EmployeeFaceProfile::query()->where('employee_id', $this->employee->id)->firstOrFail();

    expect($profile->status)->toBe(EmployeeFaceProfile::STATUS_APPROVED)
        ->and($profile->face_id)->toBe('face-' . $this->employee->id)
        ->and($this->employee->fresh()->face_image_uuid)->toBe('face-' . $this->employee->id);

    expect(FakeFaceRecognitionDriver::$enrolled)->toHaveCount(1);
});

it('rejects enrolling a face that already belongs to another employee', function () {
    FakeFaceRecognitionDriver::$nextMatch = matchFor($this->otherEmployee);

    $challenge = $this->actingAs($this->admin)
        ->postJson(route('admin.employee.face.challenge', ['employee' => $this->employee]))
        ->assertOk()
        ->json();

    $this->actingAs($this->admin)
        ->postJson(route('admin.employee.face.enroll', ['employee' => $this->employee]), [
            'token' => $challenge['token'],
            'image' => FaceTestImages::jpegDataUrl(),
        ])
        ->assertStatus(422)
        ->assertJson(['ok' => false, 'code' => 'face_in_use']);

    app(TenantContext::class)->set($this->company->id);

    expect(EmployeeFaceProfile::query()->count())->toBe(0);
});

it('keeps a self enrolment pending until an administrator approves it', function () {
    FakeFaceRecognitionDriver::$nextMatch = null;

    $challenge = $this->actingAs($this->portalUser, 'portal')
        ->postJson(route('portal.face.challenge'), ['purpose' => 'enroll'])
        ->assertOk()
        ->json();

    $this->actingAs($this->portalUser, 'portal')
        ->postJson(route('portal.face.enroll'), [
            'token' => $challenge['token'],
            'image' => FaceTestImages::jpegDataUrl(),
        ])
        ->assertOk()
        ->assertJson(['ok' => true, 'code' => 'pending']);

    app(TenantContext::class)->set($this->company->id);

    $profile = EmployeeFaceProfile::query()->firstOrFail();

    expect($profile->status)->toBe(EmployeeFaceProfile::STATUS_PENDING)
        ->and($profile->face_id)->toBeNull()
        ->and($profile->pending_image_path)->not->toBeNull();

    $profile = app(FaceEnrollmentService::class)->approve($profile, $this->admin);

    expect($profile->status)->toBe(EmployeeFaceProfile::STATUS_APPROVED)
        ->and($profile->face_id)->toBe('face-' . $this->employee->id)
        ->and($profile->pending_image_path)->toBeNull()
        ->and($this->employee->fresh()->face_image_uuid)->toBe('face-' . $this->employee->id);
});

it('revokes a face and clears the mirror', function () {
    approveFaceFor($this->employee);
    $this->employee->forceFill(['face_image_uuid' => 'face-' . $this->employee->id])->save();

    app(FaceEnrollmentService::class)->remove($this->employee, $this->admin);

    app(TenantContext::class)->set($this->company->id);

    $profile = EmployeeFaceProfile::query()->firstOrFail();

    expect($profile->status)->toBe(EmployeeFaceProfile::STATUS_REVOKED)
        ->and($profile->face_id)->toBeNull()
        ->and($this->employee->fresh()->face_image_uuid)->toBeNull()
        ->and(FakeFaceRecognitionDriver::$deleted)->toContain('face-' . $this->employee->id);
});

it('renders the kiosk and portal face pages', function () {
    $this->actingAs($this->admin)->get(route('admin.face-kiosk'))->assertOk()->assertSee('Face kiosk');
    $this->actingAs($this->portalUser, 'portal')->get(route('portal.face'))->assertOk()->assertSee('My Face ID');
});

it('redirects guests from the face kiosk', function () {
    $this->get(route('admin.face-kiosk'))->assertRedirect(route('admin.login'));
});

it('renders the disabled state on the kiosk page', function () {
    $this->settings->forceFill(['enabled' => false])->save();
    app(FaceRecognitionManager::class)->refresh();

    $this->actingAs($this->admin)
        ->get(route('admin.face-kiosk'))
        ->assertOk()
        ->assertSee('Face recognition is not enabled');
});

it('renders the employee face management page', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.employee.face', ['employee' => $this->employee]))
        ->assertOk()
        ->assertSee('Enrol this employee')
        ->assertSee('Cruz, Ana');
});

it('renders the face enrolment queue', function () {
    approveFaceFor($this->employee);

    $this->actingAs($this->admin)
        ->get(route('admin.face-enrollments'))
        ->assertOk()
        ->assertSee('Active Face IDs')
        ->assertSee('Cruz, Ana');
});

it('shows the face punch button to enrolled portal employees', function () {
    approveFaceFor($this->employee);

    Livewire::actingAs($this->portalUser)
        ->test(TimesheetPunch::class)
        ->assertSee('Punch with face');
});

it('hides the face punch button when face recognition is disabled', function () {
    approveFaceFor($this->employee);
    $this->settings->forceFill(['enabled' => false])->save();
    app(FaceRecognitionManager::class)->refresh();

    Livewire::actingAs($this->portalUser)
        ->test(TimesheetPunch::class)
        ->assertDontSee('Punch with face');
});
