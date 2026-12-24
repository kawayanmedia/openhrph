<?php

use App\Livewire\Portal\Certificates as PortalCertificates;
use App\Models\Company;
use App\Models\Document;
use App\Models\Employee;
use App\Models\EmploymentCertificateRequest;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->companyA = Company::factory()->create(['name' => 'Alpha']);
    $this->companyB = Company::factory()->create(['name' => 'Beta']);

    $this->employeeA = app(TenantContext::class)->run(
        $this->companyA->id,
        fn () => Employee::factory()->create(['company_id' => $this->companyA->id, 'first_name' => 'Alpha', 'last_name' => 'Worker']),
    );

    $this->employeeB = app(TenantContext::class)->run(
        $this->companyB->id,
        fn () => Employee::factory()->create(['company_id' => $this->companyB->id, 'first_name' => 'Beta', 'last_name' => 'Worker']),
    );

    $this->userA = User::factory()->forCompany($this->companyA)->create([
        'employee_id' => $this->employeeA->id,
        'owner' => false,
        'name' => 'Alpha Worker',
        'email' => 'alpha.worker@example.com',
    ]);

    $this->userB = User::factory()->forCompany($this->companyB)->create([
        'employee_id' => $this->employeeB->id,
        'owner' => false,
        'name' => 'Beta Worker',
        'email' => 'beta.worker@example.com',
    ]);
});

it('does not allow an employee portal user to resolve another company document for download', function (): void {
    $foreignDocument = app(TenantContext::class)->run($this->companyB->id, fn () => Document::create([
        'company_id' => $this->companyB->id,
        'owner_type' => $this->employeeB->getMorphClass(),
        'owner_id' => $this->employeeB->id,
        'title' => 'Beta Confidential File',
        'category' => 'memo',
        'classification' => Document::CLASSIFICATION_RESTRICTED,
        'status' => Document::STATUS_ACTIVE,
        'uploaded_by' => $this->userB->id,
    ]));

    $this->actingAs($this->userA, 'portal')
        ->get('/portal/documents/'.$foreignDocument->id.'/download')
        ->assertNotFound();
});

it('does not allow an employee portal user to resolve another company certificate download', function (): void {
    $foreignRequest = app(TenantContext::class)->run($this->companyB->id, fn () => EmploymentCertificateRequest::create([
        'company_id' => $this->companyB->id,
        'employee_id' => $this->employeeB->id,
        'requested_by' => $this->userB->id,
        'type' => EmploymentCertificateRequest::TYPE_COE,
        'purpose' => 'Foreign tenant access test',
        'status' => EmploymentCertificateRequest::STATUS_APPROVED,
        'certificate_number' => 'BETA-COE-001',
        'issued_at' => now()->toDateString(),
    ]));

    $this->actingAs($this->userA, 'portal')
        ->get('/portal/certificates/'.$foreignRequest->id.'/download')
        ->assertNotFound();
});

it('filters employee certificate requests to the authenticated employee', function (): void {
    app(TenantContext::class)->set($this->companyA->id);

    EmploymentCertificateRequest::create([
        'company_id' => $this->companyA->id,
        'employee_id' => $this->employeeA->id,
        'requested_by' => $this->userA->id,
        'type' => EmploymentCertificateRequest::TYPE_COE,
        'purpose' => 'Alpha personal request',
        'status' => EmploymentCertificateRequest::STATUS_PENDING,
    ]);

    $sameTenantEmployee = Employee::factory()->create([
        'company_id' => $this->companyA->id,
        'first_name' => 'Other',
        'last_name' => 'Worker',
    ]);

    EmploymentCertificateRequest::create([
        'company_id' => $this->companyA->id,
        'employee_id' => $sameTenantEmployee->id,
        'requested_by' => $this->userA->id,
        'type' => EmploymentCertificateRequest::TYPE_COE,
        'purpose' => 'Other employee confidential request',
        'status' => EmploymentCertificateRequest::STATUS_PENDING,
    ]);

    Livewire::actingAs($this->userA, 'portal')
        ->test(PortalCertificates::class)
        ->assertSee('Alpha personal request')
        ->assertDontSee('Other employee confidential request');
});
