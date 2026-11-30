<?php

namespace App\Jurisdictions\Philippines\Government\Http;

use App\Http\Controllers\Controller;
use App\Jurisdictions\Philippines\Government\Services\GovernmentLeaveForms;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Sectors\SectorManager;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use KawayanMedia\Pds\Config\PdsLayout;
use KawayanMedia\Pds\Config\PdsOptions;
use KawayanMedia\Pds\Contract\PdsRepositoryInterface;
use KawayanMedia\Pds\Exception\PdsNotFoundException;
use KawayanMedia\Pds\PdsGenerator;
use KawayanMedia\Pds\Renderer\PdsPdfRenderer;

/**
 * Streams the Government forms the packages draw: the Personal Data Sheet
 * (kawayanmedia/pds) and the CSC leave forms (kawayanmedia/leave-forms).
 *
 * The routes sit inside the admin panel, so the admin gate has already run;
 * every action still checks that the employee belongs to the signed-in
 * company and that the company is a Government agency.
 */
class GovernmentDocumentController extends Controller
{
    public function pds(Employee $employee, PdsRepositoryInterface $repository): Response
    {
        $this->authorizeEmployee($employee);

        try {
            $generator = new PdsGenerator(
                $repository,
                new PdsPdfRenderer(PdsLayout::legacyIhrmis(), new PdsOptions(accomplishedOn: now())),
            );

            $pdf = $generator->render((string) $employee->getKey());
        } catch (PdsNotFoundException) {
            abort(404, 'This employee has no Personal Data Sheet yet.');
        }

        return $this->pdf($pdf, 'pds-'.$employee->employee_number.'.pdf');
    }

    public function serviceRecord(Employee $employee, GovernmentLeaveForms $forms): Response
    {
        $this->authorizeEmployee($employee);

        return $this->pdf(
            $forms->renderer()->render($forms->serviceRecord($employee)),
            'service-record-'.$employee->employee_number.'.pdf',
        );
    }

    public function leaveCertification(Employee $employee, GovernmentLeaveForms $forms): Response
    {
        $this->authorizeEmployee($employee);

        return $this->pdf(
            $forms->renderer()->render($forms->leaveCertification($employee)),
            'leave-certification-'.$employee->employee_number.'.pdf',
        );
    }

    public function statementOfLeave(Employee $employee, GovernmentLeaveForms $forms): Response
    {
        $this->authorizeEmployee($employee);

        return $this->pdf(
            $forms->renderer()->render($forms->statementOfLeave($employee)),
            'statement-of-leave-'.$employee->employee_number.'.pdf',
        );
    }

    public function leaveApplication(LeaveRequest $leaveRequest, GovernmentLeaveForms $forms): Response
    {
        $employee = $leaveRequest->employee()->firstOrFail();

        $this->authorizeEmployee($employee);

        return $this->pdf(
            $forms->renderer()->render($forms->leaveApplication($leaveRequest)),
            'leave-application-'.$leaveRequest->getKey().'.pdf',
        );
    }

    private function authorizeEmployee(Employee $employee): void
    {
        abort_unless((int) $employee->company_id === (int) Auth::user()?->company_id, 404);

        abort_unless(app(SectorManager::class)->isGovernment((int) $employee->company_id), 404);
    }

    private function pdf(string $content, string $filename): Response
    {
        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }
}
