<?php

use App\Models\Company;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->company = Company::factory()->create(['type' => 'Government']);
    app(TenantContext::class)->set($this->company);

    $this->employee = Employee::factory()->create([
        'company_id' => $this->company->id,
        'first_name' => 'Maria',
        'last_name' => 'Santos',
    ]);

    DB::table('pds_personal_info')->insert([
        'company_id' => $this->company->id,
        'employee_id' => $this->employee->id,
        'lname' => 'Santos',
        'fname' => 'Maria',
        'birth_date' => '1994-03-18',
        'sex' => 'F',
        'res_address' => '12 Mabini Street',
    ]);

    $this->user = User::factory()->forCompany($this->company)->create(['owner' => true]);
});

it('renders the personal data sheet as a PDF', function (): void {
    $response = $this->actingAs($this->user)->get(route('admin.documents.pds', $this->employee));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($response->getContent())->toStartWith('%PDF');
});

it('renders the service record and leave forms as PDFs', function (): void {
    foreach ([
        'admin.documents.service-record',
        'admin.documents.leave-certification',
        'admin.documents.statement-of-leave',
    ] as $route) {
        $response = $this->actingAs($this->user)->get(route($route, $this->employee));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        expect($response->getContent())->toStartWith('%PDF');
    }
});

it('renders the CS Form 6 of a leave request as a PDF', function (): void {
    DB::table('leave_types')->insertOrIgnore([
        'id' => 1,
        'code' => 'VL',
        'name' => 'Vacation Leave',
        'deductable' => 1,
        'deduct_to' => 1,
        'allow_per_year' => 15,
        'is_active' => 1,
    ]);

    $leaveRequest = LeaveRequest::factory()->create([
        'employee_id' => $this->employee->id,
        'leave_type_id' => 1,
        'date_from' => '2026-02-02',
        'date_to' => '2026-02-04',
        'days_with_pay' => 3,
        'days_without_pay' => 0,
    ]);

    $response = $this->actingAs($this->user)
        ->get(route('admin.documents.leave-application', $leaveRequest));

    $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($response->getContent())->toStartWith('%PDF');
});

it('does not print government forms for a private company', function (): void {
    $private = Company::factory()->create(['type' => 'Private']);

    $employee = app(TenantContext::class)->run($private, fn (): Employee => Employee::factory()->create([
        'company_id' => $private->id,
    ]));

    $user = User::factory()->forCompany($private)->create(['owner' => true]);

    $this->actingAs($user)
        ->get(route('admin.documents.pds', $employee))
        ->assertNotFound();
});

it('links the government documents from the employee 201 file', function (): void {
    $this->actingAs($this->user)
        ->get(route('admin.employees.file', $this->employee))
        ->assertOk()
        ->assertSee(route('admin.documents.pds', $this->employee), false)
        ->assertSee(route('admin.documents.statement-of-leave', $this->employee), false);
});
