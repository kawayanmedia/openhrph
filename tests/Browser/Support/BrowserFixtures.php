<?php

namespace Tests\Browser\Support;

use App\Models\Company;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\PayrollGroup;
use App\Models\Timesheet;
use App\Models\User;

/**
 * Builds the minimal tenant data the browser suite drives through the UI.
 */
final class BrowserFixtures
{
    /**
     * @param  array<string, mixed>  $ownerAttributes
     * @return array{0: Company, 1: User}
     */
    public static function companyWithOwner(array $ownerAttributes = []): array
    {
        $owner = User::factory()->owner()->create(array_merge([
            'name' => 'Browser Owner',
            'email' => 'browser-owner@example.com',
            'password' => 'password',
        ], $ownerAttributes));

        $company = Company::factory()->create([
            'user_id' => $owner->id,
            'name' => 'Browser Company',
        ]);

        $owner->forceFill(['company_id' => $company->id])->save();

        return [$company, $owner->refresh()];
    }

    /**
     * @return array{0: Payroll, 1: Employee}
     */
    public static function openPayroll(User $owner): array
    {
        $group = PayrollGroup::factory()->create([
            'company_id' => $owner->company_id,
            'name' => 'Browser Semi-monthly',
        ]);

        $employee = Employee::factory()->create([
            'company_id' => $owner->company_id,
            'payroll_group_id' => $group->id,
            'employee_number' => 'BROWSER-001',
            'first_name' => 'Ana',
            'last_name' => 'Reyes',
            'basic_salary' => 3000000,
            'office_id' => null,
            'rest_day_pay' => true,
            'regular_holiday_pay' => true,
            'special_holiday_pay' => true,
            'premium_holiday_pay' => true,
            'overtime_pay' => true,
            'night_differential' => true,
        ]);

        $payroll = Payroll::factory()->create([
            'company_id' => $owner->company_id,
            'payroll_group_id' => $group->id,
            'payroll_date' => now()->toDateString(),
            'date_from' => now()->startOfMonth()->toDateString(),
            'date_to' => now()->toDateString(),
            'status' => Payroll::STATUS_OPEN,
        ]);

        Timesheet::factory()->create([
            'company_id' => $owner->company_id,
            'employee_id' => $employee->id,
            'employee_number' => 'BROWSER-001',
            'log_date' => now()->toDateString(),
        ]);

        return [$payroll, $employee];
    }
}
