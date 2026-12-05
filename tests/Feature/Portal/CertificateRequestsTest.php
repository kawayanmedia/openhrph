<?php

use App\Livewire\Admin\DocumentRequests;
use App\Livewire\Portal\Certificates as PortalCertificates;
use App\Models\Company;
use App\Models\Employee;
use App\Models\EmploymentCertificateRequest;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->company = Company::factory()->create(['name' => 'Certificate Portal Co']);

    app(TenantContext::class)->set($this->company->id);

    $this->employee = Employee::factory()->create([
        'company_id' => $this->company->id,
        'first_name' => 'Ana',
        'last_name' => 'Cruz',
        'employee_number' => 'E-500',
        'position' => 'Accountant',
    ]);

    $this->user = User::factory()->forCompany($this->company)->create([
        'employee_id' => $this->employee->id,
        'name' => 'Ana Cruz',
        'email' => 'ana.certificates@example.com',
    ]);
});

function submitCertificateRequest(User $user, string $purpose = 'Bank loan application'): EmploymentCertificateRequest
{
    Livewire::actingAs($user, 'portal')
        ->test(PortalCertificates::class)
        ->set('type', EmploymentCertificateRequest::TYPE_COE)
        ->set('purpose', $purpose)
        ->call('submit')
        ->assertHasNoErrors();

    return EmploymentCertificateRequest::query()->latest('id')->firstOrFail();
}

it('lets an employee request a certificate', function (): void {
    $request = submitCertificateRequest($this->user);

    expect($request->status)->toBe(EmploymentCertificateRequest::STATUS_PENDING)
        ->and($request->type)->toBe(EmploymentCertificateRequest::TYPE_COE)
        ->and($request->employee_id)->toBe($this->employee->id);
});

it('prevents duplicate pending requests of the same type', function (): void {
    submitCertificateRequest($this->user);

    Livewire::actingAs($this->user, 'portal')
        ->test(PortalCertificates::class)
        ->set('type', EmploymentCertificateRequest::TYPE_COE)
        ->set('purpose', 'Another purpose')
        ->call('submit')
        ->assertHasErrors('type');

    expect(EmploymentCertificateRequest::query()->count())->toBe(1);
});

it('forbids downloading a certificate before approval', function (): void {
    $request = submitCertificateRequest($this->user);

    $this->actingAs($this->user, 'portal')
        ->get(route('portal.certificates.download', $request))
        ->assertForbidden();
});

it('lets an admin approve a request and the employee download the certificate', function (): void {
    $request = submitCertificateRequest($this->user);

    $admin = User::factory()->forCompany($this->company)->create([
        'name' => 'HR Admin',
        'email' => 'hr@example.com',
        'owner' => true,
    ]);

    Livewire::actingAs($admin)
        ->test(DocumentRequests::class)
        ->call('select', $request->id)
        ->call('approve')
        ->assertHasNoErrors();

    $request->refresh();

    expect($request->status)->toBe(EmploymentCertificateRequest::STATUS_APPROVED)
        ->and($request->certificate_number)->not->toBeNull()
        ->and($request->issued_at)->not->toBeNull();

    $response = $this->actingAs($this->user, 'portal')
        ->get(route('portal.certificates.download', $request));

    $response->assertOk();

    expect($response->headers->get('content-type'))->toContain('pdf')
        ->and((string) $response->getContent())->toStartWith('%PDF');
});

it('requires a reason when rejecting a certificate request', function (): void {
    $request = submitCertificateRequest($this->user);

    $admin = User::factory()->forCompany($this->company)->create(['owner' => true]);

    Livewire::actingAs($admin)
        ->test(DocumentRequests::class)
        ->call('select', $request->id)
        ->call('reject')
        ->assertHasErrors('rejectionReason');

    expect($request->refresh()->status)->toBe(EmploymentCertificateRequest::STATUS_PENDING);
});

it('prevents another employee from downloading an approved certificate', function (): void {
    $request = submitCertificateRequest($this->user);

    $request->forceFill([
        'status' => EmploymentCertificateRequest::STATUS_APPROVED,
        'certificate_number' => 'COE-2026-00001',
        'issued_at' => now()->toDateString(),
    ])->save();

    $otherEmployee = Employee::factory()->create(['company_id' => $this->company->id]);
    $otherUser = User::factory()->forCompany($this->company)->create(['employee_id' => $otherEmployee->id]);

    $this->actingAs($otherUser, 'portal')
        ->get(route('portal.certificates.download', $request))
        ->assertForbidden();
});
