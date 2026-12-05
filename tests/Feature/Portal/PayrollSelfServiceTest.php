<?php

use App\Livewire\Portal\Payroll\Compensation as PortalCompensation;
use App\Livewire\Portal\Payroll\Contributions as PortalContributions;
use App\Livewire\Portal\Payroll\Loans as PortalLoans;
use App\Models\Company;
use App\Models\Compensation;
use App\Models\Employee;
use App\Models\EmployeeCompensation;
use App\Models\EmployeeLoan;
use App\Models\Payroll;
use App\Models\PayrollDetail;
use App\Models\PayrollGroup;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->company = Company::factory()->create(['name' => 'Payroll Portal Co']);

    app(TenantContext::class)->set($this->company->id);

    $this->employee = Employee::factory()->create([
        'company_id' => $this->company->id,
        'first_name' => 'Ana',
        'last_name' => 'Cruz',
        'employee_number' => 'E-100',
    ]);

    $this->user = User::factory()->forCompany($this->company)->create([
        'employee_id' => $this->employee->id,
        'name' => 'Ana Cruz',
        'email' => 'ana.payroll@example.com',
    ]);

    $this->group = PayrollGroup::factory()->create(['company_id' => $this->company->id]);
});

function portalPayslip(Payroll $payroll, Employee $employee, array $overrides = []): PayrollDetail
{
    return PayrollDetail::factory()->create(array_merge([
        'company_id' => $payroll->company_id,
        'payroll_id' => $payroll->getKey(),
        'employee_id' => $employee->getKey(),
        'gross_income' => 15000,
        'total_deductions' => 2000,
        'net_pay' => 13000,
    ], $overrides));
}

it('lists only approved and closed payslips in payroll history', function (): void {
    $approved = Payroll::factory()->create([
        'company_id' => $this->company->id,
        'payroll_group_id' => $this->group->id,
        'status' => Payroll::STATUS_APPROVED,
        'payroll_date' => '2026-11-15',
        'date_from' => '2026-11-01',
        'date_to' => '2026-11-15',
    ]);

    $processed = Payroll::factory()->create([
        'company_id' => $this->company->id,
        'payroll_group_id' => $this->group->id,
        'status' => Payroll::STATUS_PROCESSED,
        'payroll_date' => '2026-10-15',
        'date_from' => '2026-10-01',
        'date_to' => '2026-10-15',
    ]);

    portalPayslip($approved, $this->employee, ['net_pay' => 13000]);
    portalPayslip($processed, $this->employee, ['net_pay' => 99000]);

    $this->actingAs($this->user, 'portal')
        ->get('/portal/payslips')
        ->assertOk()
        ->assertSee('Nov 15, 2026')
        ->assertDontSee('Oct 15, 2026')
        ->assertDontSee('99,000.00');
});

it('downloads the signed-in employee own payslip', function (): void {
    $payroll = Payroll::factory()->create([
        'company_id' => $this->company->id,
        'payroll_group_id' => $this->group->id,
        'status' => Payroll::STATUS_APPROVED,
        'payroll_date' => '2026-11-15',
        'date_from' => '2026-11-01',
        'date_to' => '2026-11-15',
    ]);

    $detail = portalPayslip($payroll, $this->employee);

    $response = $this->actingAs($this->user, 'portal')
        ->get(route('portal.payslips.download', $detail));

    $response->assertOk();

    expect($response->headers->get('content-type'))->toContain('pdf')
        ->and((string) $response->getContent())->toStartWith('%PDF');
});

it('prevents downloading another employee payslip', function (): void {
    $other = Employee::factory()->create(['company_id' => $this->company->id]);

    $payroll = Payroll::factory()->create([
        'company_id' => $this->company->id,
        'payroll_group_id' => $this->group->id,
        'status' => Payroll::STATUS_APPROVED,
    ]);

    $detail = portalPayslip($payroll, $other);

    $this->actingAs($this->user, 'portal')
        ->get(route('portal.payslips.download', $detail))
        ->assertForbidden();
});

it('shows only the employee own active compensation lines', function (): void {
    $allowance = Compensation::create([
        'company_id' => $this->company->id,
        'code' => 'TRANSPORT',
        'name' => 'Transport Allowance',
        'group' => Compensation::GROUP_ALLOWANCE,
    ]);

    EmployeeCompensation::create([
        'employee_id' => $this->employee->id,
        'compensation_id' => $allowance->id,
        'amount' => 5000,
        'status' => EmployeeCompensation::STATUS_NOT_RELEASE,
        'is_active' => true,
        'is_never_expires' => true,
    ]);

    $this->actingAs($this->user, 'portal')
        ->get('/portal/compensation')
        ->assertOk()
        ->assertSee('Transport Allowance')
        ->assertSee('5,000.00');

    Livewire::actingAs($this->user, 'portal')
        ->test(PortalCompensation::class)
        ->assertOk();
});

it('shows statutory contributions from the latest approved payslip', function (): void {
    $payroll = Payroll::factory()->create([
        'company_id' => $this->company->id,
        'payroll_group_id' => $this->group->id,
        'status' => Payroll::STATUS_APPROVED,
        'payroll_date' => '2026-11-15',
        'date_from' => '2026-11-01',
        'date_to' => '2026-11-15',
    ]);

    portalPayslip($payroll, $this->employee, [
        'sss_employee' => 500,
        'sss_employer' => 1000,
        'philhealth_employee' => 375,
        'philhealth_employer' => 375,
        'hdmf_employee' => 100,
        'hdmf_employer' => 100,
        'withholding_tax' => 750,
        'total_employee' => 975,
        'total_employer' => 1475,
    ]);

    $this->actingAs($this->user, 'portal')
        ->get('/portal/contributions')
        ->assertOk()
        ->assertSee('PhilHealth')
        ->assertSee('975.00');

    Livewire::actingAs($this->user, 'portal')
        ->test(PortalContributions::class)
        ->assertOk();
});

it('shows the employee own loans and balances', function (): void {
    $loan = new EmployeeLoan;
    $loan->forceFill([
        'company_id' => $this->company->id,
        'employee_id' => $this->employee->id,
        'reference_number' => 'LOAN-2026-001',
        'type' => 'SSS Salary Loan',
        'amount' => 20000,
        'balance' => 12000,
        'terms' => 12,
        'scheme' => 'monthly',
        'monthly_amortization' => 1000,
        'is_active' => true,
    ])->save();

    $this->actingAs($this->user, 'portal')
        ->get('/portal/loans')
        ->assertOk()
        ->assertSee('SSS Salary Loan')
        ->assertSee('12,000.00');

    Livewire::actingAs($this->user, 'portal')
        ->test(PortalLoans::class)
        ->assertOk();
});
