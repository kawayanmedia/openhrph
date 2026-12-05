<?php

namespace App\Http\Controllers\Portal;

use App\Gateways\PayslipGateway;
use App\Models\Payroll;
use App\Models\PayrollDetail;
use Illuminate\Support\Facades\Auth;

class PayslipDownloadController
{
    public function __invoke(PayrollDetail $payrollDetail, PayslipGateway $gateway)
    {
        $user = Auth::guard('portal')->user();
        $employee = $user?->employee;

        abort_unless($employee !== null && (int) $payrollDetail->employee_id === (int) $employee->getKey(), 403);

        $payroll = $payrollDetail->payroll;

        abort_unless(
            $payroll !== null && in_array($payroll->status, [Payroll::STATUS_APPROVED, Payroll::STATUS_CLOSED], true),
            403,
        );

        $gateway->get($payrollDetail->getKey());

        return $gateway->generatePdf();
    }
}
