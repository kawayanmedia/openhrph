<?php

namespace App\Jobs;

use App\Models\Payroll;
use App\Models\PayrollDetail;
use App\Models\User;
use App\Notifications\Portal\PayslipReleasedNotification;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class NotifyPayslipsReleased implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $payrollId) {}

    public function handle(): void
    {
        $payroll = Payroll::withoutTenant()->find($this->payrollId);

        if ($payroll === null || ! in_array($payroll->status, [Payroll::STATUS_APPROVED, Payroll::STATUS_CLOSED], true)) {
            return;
        }

        app(TenantContext::class)->run((int) $payroll->company_id, function () use ($payroll): void {
            PayrollDetail::query()
                ->with('payroll')
                ->where('payroll_id', $payroll->getKey())
                ->orderBy('id')
                ->chunkById(200, function ($details): void {
                    foreach ($details as $detail) {
                        User::query()
                            ->where('employee_id', $detail->employee_id)
                            ->get()
                            ->each(fn (User $user) => $user->notify(new PayslipReleasedNotification($detail)));
                    }
                });
        });
    }
}
