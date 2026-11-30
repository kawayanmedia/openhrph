<?php

use App\Jobs\ApproveLeaveJob;
use App\Models\Company;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * Seeds one catalogue leave type. The rows are shared (company_id null) so the
 * catalogue scope shows them to the tenant.
 */
function governmentLeaveType(int $id, string $code, string $name): void
{
    DB::table('leave_types')->insertOrIgnore([
        'id' => $id,
        'code' => $code,
        'name' => $name,
        'deductable' => 1,
        'deduct_to' => 1,
        'allow_per_year' => 15,
        'is_active' => 1,
    ]);
}

beforeEach(function (): void {
    $this->company = Company::factory()->create(['type' => 'Government']);
    app(TenantContext::class)->set($this->company);
    $this->employee = Employee::factory()->create(['company_id' => $this->company->id]);

    governmentLeaveType(1, 'VL', 'Vacation Leave');
    governmentLeaveType(2, 'SL', 'Sick Leave');
    governmentLeaveType(19, 'LWP', 'Leave Without Pay');
});

it('posts an approved vacation leave to the CSC leave card', function (): void {
    $request = LeaveRequest::factory()->create([
        'employee_id' => $this->employee->id,
        'leave_type_id' => 1,
        'date_from' => '2026-02-02',
        'date_to' => '2026-02-04',
        'days_with_pay' => 3,
        'days_without_pay' => 0,
        'status' => LeaveRequest::PENDING,
    ]);

    (new ApproveLeaveJob($request, $this->employee))->handle();

    $card = DB::table('leave_card')->where('employee_id', $this->employee->id)->get();

    expect($card)->toHaveCount(1)
        ->and((float) $card[0]->v_abs)->toBe(3.0)
        ->and((float) $card[0]->s_abs)->toBe(0.0)
        ->and($card[0]->action_take)->toBe('February 2-4, 2026')
        ->and((int) $card[0]->company_id)->toBe($this->company->id);
});

it('does not duplicate the card row when the approval runs twice', function (): void {
    $request = LeaveRequest::factory()->create([
        'employee_id' => $this->employee->id,
        'leave_type_id' => 1,
        'date_from' => '2026-02-02',
        'date_to' => '2026-02-04',
        'days_with_pay' => 3,
        'days_without_pay' => 0,
        'status' => LeaveRequest::PENDING,
    ]);

    (new ApproveLeaveJob($request, $this->employee))->handle();
    (new ApproveLeaveJob($request->fresh(), $this->employee))->handle();

    expect(DB::table('leave_card')->where('employee_id', $this->employee->id)->count())->toBe(1);
});

it('posts unpaid leave to the absence-without-pay column', function (): void {
    $request = LeaveRequest::factory()->create([
        'employee_id' => $this->employee->id,
        'leave_type_id' => 19,
        'date_from' => '2026-02-09',
        'date_to' => '2026-02-10',
        'days_with_pay' => 0,
        'days_without_pay' => 2,
        'status' => LeaveRequest::PENDING,
    ]);

    (new ApproveLeaveJob($request, $this->employee))->handle();

    $card = DB::table('leave_card')->where('employee_id', $this->employee->id)->first();

    expect($card)->not->toBeNull()
        ->and((float) $card->v_abs_wop)->toBe(2.0)
        ->and($card->action_take)->toBe('February 9-10, 2026 (WOP)');
});

it('leaves a private sector leave card empty', function (): void {
    $private = Company::factory()->create(['type' => 'Private']);

    app(TenantContext::class)->run($private, function () use ($private): void {
        $employee = Employee::factory()->create(['company_id' => $private->id]);

        $request = LeaveRequest::factory()->create([
            'employee_id' => $employee->id,
            'leave_type_id' => 1,
            'date_from' => '2026-02-02',
            'date_to' => '2026-02-04',
            'days_with_pay' => 3,
            'days_without_pay' => 0,
            'status' => LeaveRequest::PENDING,
        ]);

        (new ApproveLeaveJob($request, $employee))->handle();
    });

    expect(DB::table('leave_card')->count())->toBe(0);
});
