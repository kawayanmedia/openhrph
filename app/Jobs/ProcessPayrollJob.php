<?php

namespace App\Jobs;

use App\Jurisdictions\Philippines\Government\Services\LeaveCardPoster;
use App\Models\Payroll;
use App\Models\PayrollDate;
use App\Services\Payroll\Engine\EngineManager;
use App\Services\Payroll\Engine\PayrollEngineException;
use App\Services\Payroll\PayrollPeriodState;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;
use Illuminate\Support\Facades\DB;

class ProcessPayrollJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public Payroll $payroll) {}

    /**
     * Run small payrolls immediately so the operator sees the result without a
     * queue worker; larger runs are queued.
     */
    public static function dispatchFor(Payroll $payroll): void
    {
        $threshold = (int) config('payroll.engine.inline_threshold', 50);
        $employees = $payroll->payrollGroup?->employees()->count() ?? 0;

        if ($employees <= $threshold) {
            dispatch_sync(new static($payroll));

            return;
        }

        static::dispatch($payroll);
    }

    public function handle(EngineManager $manager): void
    {
        // A queue retry or duplicate dispatch may only claim a queued run once.
        // The conditional UPDATE is atomic on MySQL and works across workers.
        $claimed = DB::table('payrolls')
            ->where('id', $this->payroll->getKey())
            ->where('company_id', $this->payroll->company_id)
            ->where('status', Payroll::STATUS_QUEUED)
            ->update([
                'status' => Payroll::STATUS_RUNNING,
                'failed_reason' => null,
                'updated_at' => now(),
            ]);

        if ($claimed !== 1) {
            return;
        }

        $this->payroll->refresh();

        app(PayrollPeriodState::class)->mark($this->payroll, PayrollDate::STATUS_RUNNING);

        $employees = $this->payroll->payrollGroup?->employees()->count() ?? 0;

        try {
            $result = $manager->engine()->process($this->payroll);
        } catch (PayrollEngineException $e) {
            $this->fail($e);

            return;
        }

        // The engine writer may already have marked the run processed. Do
        // not overwrite a concurrent approval or reopen that happened after
        // the writer committed.
        DB::table('payrolls')
            ->where('id', $this->payroll->getKey())
            ->where('company_id', $this->payroll->company_id)
            ->whereIn('status', [Payroll::STATUS_RUNNING, Payroll::STATUS_PROCESSED])
            ->update([
                'status' => Payroll::STATUS_PROCESSED,
                'engine_version' => $result->engineVersion,
                'processed_at' => now(),
                'processed_employees' => $result->employees,
                'total_employees' => $employees ?: $result->employees,
                'failed_reason' => null,
                'updated_at' => now(),
            ]);

        $this->payroll->refresh();

        $this->postLeaveCardUndertime();
    }

    /**
     * Government payroll also records the month's late and undertime minutes on
     * the leave card. The payroll rows are already written, so a card failure is
     * reported but never marks the run as failed.
     */
    private function postLeaveCardUndertime(): void
    {
        try {
            app(LeaveCardPoster::class)->postUndertimeForPayroll($this->payroll);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $failed = DB::table('payrolls')
            ->where('id', $this->payroll->getKey())
            ->where('company_id', $this->payroll->company_id)
            ->where('status', Payroll::STATUS_RUNNING)
            ->update([
                'status' => 'failed',
                'failed_reason' => $exception?->getMessage(),
                'updated_at' => now(),
            ]);

        if ($failed === 1) {
            app(PayrollPeriodState::class)->mark($this->payroll, PayrollDate::STATUS_OPEN);
        }
    }
}
