<?php

namespace App\Gateways;

use App\Models\Company;
use App\Models\EmploymentCertificateRequest;
use App\Models\Office;
use App\Models\Signatory;
use FPDF;
use Illuminate\Http\Response;

/**
 * Renders an approved employment certificate as a PDF.
 */
class EmploymentCertificateGateway
{
    public function download(EmploymentCertificateRequest $request): Response
    {
        return response($this->pdfBytes($request), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$this->fileName($request).'"',
        ]);
    }

    public function pdfBytes(EmploymentCertificateRequest $request): string
    {
        return (string) $this->pdf($request)->Output('S', $this->fileName($request));
    }

    protected function fileName(EmploymentCertificateRequest $request): string
    {
        return 'certificate-'.($request->certificate_number ?: $request->getKey()).'.pdf';
    }

    protected function pdf(EmploymentCertificateRequest $request): FPDF
    {
        $request->loadMissing(['employee.office', 'employee.department', 'employee.employmentType']);
        $employee = $request->employee;
        $company = Company::query()->find($request->company_id);

        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->SetMargins(20, 18, 20);
        $pdf->SetAutoPageBreak(true, 20);
        $pdf->AddPage();

        $this->header($pdf, $company);

        $pdf->Ln(6);
        $pdf->SetFont('Arial', 'B', 13);
        $pdf->Cell(0, 8, $this->text($this->titleFor($request)), 0, 1, 'C');
        $pdf->Ln(6);

        $pdf->SetFont('Arial', '', 11);
        foreach ($this->paragraphs($request, $employee) as $paragraph) {
            $pdf->MultiCell(0, 6, $this->text($paragraph), 0, 'J');
            $pdf->Ln(3);
        }

        $pdf->Ln(10);
        $this->signature($pdf, $employee?->office, $request);

        $pdf->SetY(-28);
        $pdf->SetFont('Arial', '', 8);
        $pdf->SetTextColor(110);
        $pdf->Cell(0, 5, $this->text('Certificate no. '.($request->certificate_number ?? '-')), 0, 1, 'L');
        $pdf->Cell(0, 5, $this->text('Generated '.now()->format('d M Y H:i')), 0, 1, 'L');
        $pdf->SetTextColor(0);

        return $pdf;
    }

    protected function header(FPDF $pdf, ?Company $company): void
    {
        $companyName = trim((string) (get_setting('company_name') ?: $company?->name ?: config('app.name')));

        $pdf->SetFont('Arial', 'B', 14);
        $pdf->Cell(0, 7, $this->text($companyName), 0, 1, 'C');

        $address = collect([
            trim((string) $company?->address_no.' '.$company?->street),
            $company?->tel_number,
            $company?->email,
        ])->filter()->implode(' · ');

        if ($address !== '') {
            $pdf->SetFont('Arial', '', 9);
            $pdf->SetTextColor(110);
            $pdf->Cell(0, 5, $this->text($address), 0, 1, 'C');
            $pdf->SetTextColor(0);
        }

        $pdf->SetDrawColor(190);
        $pdf->Line(20, $pdf->GetY() + 3, 190, $pdf->GetY() + 3);
    }

    protected function titleFor(EmploymentCertificateRequest $request): string
    {
        return match ($request->type) {
            EmploymentCertificateRequest::TYPE_COMPENSATION => 'CERTIFICATE OF COMPENSATION',
            default => 'CERTIFICATE OF EMPLOYMENT',
        };
    }

    /**
     * @return list<string>
     */
    protected function paragraphs(EmploymentCertificateRequest $request, $employee): array
    {
        $name = trim((string) ($employee?->first_name ?? '').' '.($employee?->middle_name ?? '').' '.($employee?->last_name ?? ''));
        $position = trim((string) ($employee?->position ?? '')) ?: 'employee';
        $company = trim((string) (get_setting('company_name') ?: config('app.name')));
        $startDate = $employee?->date_hired?->format('d F Y') ?? $employee?->activeEmployment?->start_date?->format('d F Y') ?? 'the start of employment';
        $monthly = currency_symbol().number_format(((float) ($employee?->basic_salary ?? 0)) / 100, 2);

        $paragraphs = ['TO WHOM IT MAY CONCERN:'];

        $paragraphs[] = sprintf(
            'This is to certify that %s is employed with %s as %s since %s.',
            $name,
            $company,
            $position,
            $startDate,
        );

        if (in_array($request->type, [
            EmploymentCertificateRequest::TYPE_COE_WITH_COMPENSATION,
            EmploymentCertificateRequest::TYPE_COMPENSATION,
        ], true)) {
            $paragraphs[] = sprintf('This further certifies that the employee is receiving a monthly basic salary of %s.', $monthly);
        }

        $paragraphs[] = sprintf(
            'This certification is issued upon the request of %s for %s.',
            $name,
            rtrim(trim((string) $request->purpose), '.').'.',
        );

        $paragraphs[] = sprintf(
            'Issued this %s at %s.',
            ($request->issued_at ?? now())->format('d F Y'),
            $company,
        );

        return $paragraphs;
    }

    protected function signature(FPDF $pdf, ?Office $office, EmploymentCertificateRequest $request): void
    {
        $name = trim((string) ($office?->head ?? ''));
        $position = trim((string) ($office?->position ?? ''));

        if ($name === '') {
            $signatory = Signatory::query()->orderBy('id')->first();
            $name = trim((string) ($signatory?->name ?? ''));
            $position = trim((string) ($signatory?->position ?? ''));
        }

        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(80, 6, $this->text($name !== '' ? $name : 'Authorized Signatory'), 0, 1, 'L');
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(80, 5, $this->text($position !== '' ? $position : 'Authorized Signatory'), 0, 1, 'L');
    }

    /**
     * Core FPDF fonts are single-byte, so keep the form inside cp1252.
     */
    protected function text(string $value): string
    {
        $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT', $value);

        return $converted === false ? $value : $converted;
    }
}
