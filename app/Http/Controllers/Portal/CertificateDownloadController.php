<?php

namespace App\Http\Controllers\Portal;

use App\Gateways\EmploymentCertificateGateway;
use App\Models\EmploymentCertificateRequest;
use Illuminate\Support\Facades\Auth;

class CertificateDownloadController
{
    public function __invoke(EmploymentCertificateRequest $certificateRequest, EmploymentCertificateGateway $gateway)
    {
        $user = Auth::guard('portal')->user();
        $employee = $user?->employee;

        abort_unless($employee !== null && (int) $certificateRequest->employee_id === (int) $employee->getKey(), 403);
        abort_unless($certificateRequest->isApproved(), 403, 'This certificate request has not been approved.');

        return $gateway->download($certificateRequest);
    }
}
