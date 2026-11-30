<?php

namespace App\Jurisdictions\Philippines\Government\Legacy;

use KawayanMedia\Pds\Config\PdsTables;
use KawayanMedia\Pds\Contract\PdsRepositoryInterface;
use KawayanMedia\Pds\Model\Pds;
use KawayanMedia\Pds\Support\PdsSection;

/**
 * PDS read side for the CS Form 212 PDF.
 *
 * Every section is read through {@see PdsTables}, which points at the tables
 * this application stores the CS Form 212 in: the legacy names for volunteer
 * work and training, `service_records` for the service record page, and
 * `employees` for the profile. When an employee has no personal information row
 * yet, the values the employee record already holds are used instead of
 * printing a blank first page.
 */
final class EloquentPdsRepository extends LegacyStore implements PdsRepositoryInterface
{
    private readonly PdsTables $tables;

    public function __construct(?PdsTables $tables = null)
    {
        $this->tables = $tables ?? PdsTables::fromArray(
            [
                PdsSection::PROFILE => 'employees',
                PdsSection::VOLUNTEER => 'pds_voluntary_works',
                PdsSection::TRAINING => 'pds_trainings',
                PdsSection::SERVICE_RECORD => 'service_records',
            ],
            [PdsSection::PROFILE => 'id'],
        );
    }

    public function find(string $employeeId): ?Pds
    {
        $employee = $this->selectFirst($this->tables->table(PdsSection::PROFILE), [
            $this->tables->key(PdsSection::PROFILE) => $employeeId,
        ]);

        if ($employee === null) {
            return null;
        }

        return Pds::fromArray([
            'employee_id' => $employeeId,
            'personal' => $this->personal($employeeId, $employee),
            'family' => $this->firstRow(PdsSection::FAMILY, $employeeId),
            'children' => $this->rows(PdsSection::CHILDREN, $employeeId),
            'education' => $this->rows(PdsSection::EDUCATION, $employeeId),
            'eligibility' => $this->rows(PdsSection::ELIGIBILITY, $employeeId),
            'work' => $this->rows(PdsSection::WORK, $employeeId),
            'volunteer' => $this->rows(PdsSection::VOLUNTEER, $employeeId),
            'training' => $this->rows(PdsSection::TRAINING, $employeeId),
            'other_info' => $this->firstRow(PdsSection::OTHER_INFO, $employeeId),
            'questions' => $this->rows(PdsSection::QUESTIONS, $employeeId),
            'references' => $this->rows(PdsSection::REFERENCES, $employeeId),
        ]);
    }

    /**
     * @param  array<string, mixed>  $employee
     * @return array<string, mixed>
     */
    private function personal(string $employeeId, array $employee): array
    {
        $row = $this->firstRow(PdsSection::PERSONAL, $employeeId);

        if ($row !== null) {
            return $row;
        }

        return [
            'lname' => $employee['last_name'] ?? '',
            'fname' => $employee['first_name'] ?? '',
            'mname' => $employee['middle_name'] ?? '',
            'extension' => $employee['extension'] ?? '',
            'birth_date' => $employee['birth_date'] ?? '',
            'sex' => $employee['sex'] ?? '',
            'gsis' => $employee['gsis_number'] ?? '',
            'pagibig' => $employee['hdmf_number'] ?? '',
            'philhealth' => $employee['philhealth_number'] ?? '',
            'sss' => $employee['sss_number'] ?? '',
            'res_address' => $employee['res_address'] ?? '',
            'agency_employee_no' => $employee['employee_number'] ?? '',
            'tin' => $employee['tin_number'] ?? '',
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(string $section, string $employeeId): array
    {
        return $this->selectRows($this->tables->table($section), [
            $this->tables->key($section) => $employeeId,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function firstRow(string $section, string $employeeId): ?array
    {
        return $this->selectFirst($this->tables->table($section), [
            $this->tables->key($section) => $employeeId,
        ]);
    }
}
