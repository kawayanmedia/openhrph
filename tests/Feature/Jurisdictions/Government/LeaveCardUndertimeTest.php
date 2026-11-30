<?php

use App\Jurisdictions\Philippines\Government\Services\LeaveCardPoster;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Setting;
use App\Models\Timesheet;
use App\Support\Installation\Installation;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->company = Company::factory()->create(['type' => 'Government']);
    app(TenantContext::class)->set($this->company);
    $this->employee = Employee::factory()->create(['company_id' => $this->company->id]);
});

/**
 * @param  array<string, int>  $minutes  log date => minutes
 */
function governmentTardiness(Employee $employee, array $minutes): void
{
    foreach ($minutes as $date => $value) {
        $timesheet = Timesheet::factory()->create([
            'employee_id' => $employee->id,
            'employee_number' => $employee->employee_number,
            'log_date' => $date,
        ]);

        $timesheet->forceFill([
            'late_minutes' => (int) floor($value / 2),
            'undertime_minutes' => (int) ceil($value / 2),
        ])->save();
    }
}

it('posts the month of late and undertime minutes as one UT leave card row', function (): void {
    governmentTardiness($this->employee, [
        '2026-01-05' => 30,
        '2026-01-06' => 45,
    ]);

    $row = app(LeaveCardPoster::class)
        ->postUndertimeForMonth((int) $this->company->id, (int) $this->employee->id, 2026, 1);

    expect($row)->not->toBeNull()
        ->and($row['particulars'])->toBe('UT-0-1-15')
        ->and($row['action_take'])->toBe('Jan. 2026 Undertime')
        ->and($row['date'])->toBe('2026-01-31')
        ->and((int) $row['enabled'])->toBe(0);

    expect(DB::table('leave_card')->where('employee_id', $this->employee->id)->count())->toBe(1);
});

it('marks the undertime row as active when tardy_autodeduct is on', function (): void {
    Setting::query()->create(['key' => 'tardy_autodeduct', 'value' => 'yes']);

    governmentTardiness($this->employee, ['2026-01-05' => 60]);

    app(LeaveCardPoster::class)
        ->postUndertimeForMonth((int) $this->company->id, (int) $this->employee->id, 2026, 1);

    expect((int) DB::table('leave_card')->where('employee_id', $this->employee->id)->value('enabled'))->toBe(1);
});

it('removes the undertime row when the month has no minutes left', function (): void {
    governmentTardiness($this->employee, ['2026-01-05' => 60]);

    $poster = app(LeaveCardPoster::class);
    $poster->postUndertimeForMonth((int) $this->company->id, (int) $this->employee->id, 2026, 1);

    Timesheet::query()->update(['late_minutes' => 0, 'undertime_minutes' => 0]);

    expect($poster->postUndertimeForMonth((int) $this->company->id, (int) $this->employee->id, 2026, 1))
        ->toBeNull();

    expect(DB::table('leave_card')->where('employee_id', $this->employee->id)->count())->toBe(0);
});

it('repairs the card with the leave-card:undertime command', function (): void {
    Installation::set(Installation::KEY_SECTOR, Installation::SECTOR_GOVERNMENT);

    governmentTardiness($this->employee, ['2026-01-05' => 60]);

    $this->artisan('leave-card:undertime', ['year' => 2026, 'month' => 1])
        ->expectsOutputToContain('Dry run')
        ->assertSuccessful();

    expect(DB::table('leave_card')->count())->toBe(0);

    $this->artisan('leave-card:undertime', ['year' => 2026, 'month' => 1, '--apply' => true])
        ->assertSuccessful();

    expect(DB::table('leave_card')->where('employee_id', $this->employee->id)->count())->toBe(1);
});
