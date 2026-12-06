# OpenHR PH — HR System Architecture and Implementation Plan

**Stack:** Laravel 13, Livewire 3 and Go payroll engine (verify exact deployed versions against the repository)  
**Objective:** Shared platform with distinct private-sector and government-sector HR domains

This document describes a target architecture. It is not a mandate to restructure working code or duplicate existing tables. Inspect the current repository and evolve it incrementally.

## 1. Architectural principles

1. Keep business rules in domain services, not UI components.
2. Separate shared platform capabilities from sector-specific policies and processes.
3. Use effective-dated, source-backed statutory and employment rules.
4. Make payroll calculations reproducible.
5. Enforce tenant isolation in every data-access and background-job path.
6. Preserve historical employee, approval and payroll decisions.
7. Use explicit, versioned integration contracts.
8. Reuse existing services, models and migrations.
9. Apply least-privilege access to sensitive employee information.
10. Require human oversight for consequential HR decisions and AI assistance.

## 2. Domain boundaries

### Shared platform

- Identity and Access
- Tenancy and Organization
- Employee Master Data
- Employee Documents
- Employee Self-Service
- Workflow and Approvals
- Notifications
- Audit and Compliance History
- Reporting
- API and Integrations
- Configuration and Reference Data

### Private-sector domains

- Recruitment
- Onboarding
- Employment Management
- Contracts
- Attendance
- Leave
- Overtime
- Payroll
- Benefits
- Compensation
- Performance
- Learning and Development
- Labor Relations
- Disciplinary Cases
- Separation and Final Pay

### Government-sector domains

- Agency Organization
- Plantilla and Position Management
- Government Recruitment and Selection
- HRMPSB
- Appointment Management
- PDS and Service Records
- Personnel Actions
- Government Leave
- Government Payroll
- Performance Management
- Competency-Based HRM
- SALN
- Learning and Development
- Retirement and Separation
- Government Reports

### Philippine compliance domains

- Jurisdiction and Sector Rules
- Statutory Contributions
- Withholding Tax
- Minimum Wage Validation
- Payroll Deductions
- Remittance Processing
- Statutory Forms
- Compliance Source Registry
- Compliance Validation

## 3. Suggested Laravel logical organization

Adapt to existing namespace and folder conventions; do not move code solely to match this example.

```text
app/
  Domains/
    Shared/
      Identity/
      Tenancy/
      Organization/
      Employee/
      Documents/
      SelfService/
      Workflow/
      Notifications/
      Audit/
      Reporting/

    PrivateSector/
      Recruitment/
      Onboarding/
      Employment/
      Contracts/
      Attendance/
      Leave/
      Payroll/
      Benefits/
      Compensation/
      Performance/
      Learning/
      LaborRelations/
      Separation/

    Government/
      Agency/
      Plantilla/
      Position/
      Recruitment/
      HRMPSB/
      Appointments/
      PersonnelActions/
      PDS/
      ServiceRecords/
      Leave/
      Payroll/
      Performance/
      Competency/
      SALN/
      Learning/
      Retirement/
      Reports/

    Philippines/
      Statutory/
      Tax/
      MinimumWage/
      Remittance/
      Forms/
      Compliance/
      Sources/

  Integrations/
    PayrollEngine/
    Biometrics/
    Accounting/
    Banking/
    Email/
    DocumentSigning/
```

## 4. Sector and policy resolution

Use a central policy-resolution service or the existing equivalent. Conceptual contract:

```php
interface SectorPolicyResolver
{
    public function resolve(
        string $sector,
        string $policy,
        Carbon $effectiveDate
    ): SectorPolicy;
}
```

Resolution should consider:

- Tenant or installation.
- Sector: private or government.
- Employee classification and employment relationship.
- Work location where relevant.
- Effective date.
- Policy version and approval status.
- Supporting source record.

Do not use one global set of hard-coded leave, payroll or employment rules. A government installation must not accidentally apply private-sector behavior. If an organization can support multiple legal entities or sectors, make sector assignment explicit at the appropriate organization/employment level.

## 5. Data model guidance

These are logical entities, not instructions to create duplicate tables. Reuse current models and migrations after inspection.

### Shared entities

- tenants / companies
- organizations
- organizational_units
- users, roles and permissions
- employees
- employment_records
- employee_documents
- employee_dependents
- employee_requests
- workflow_instances
- workflow_steps
- approval_decisions
- audit_events
- notifications

### Private entities

- job_requisitions
- job_postings
- candidates
- applications
- interviews
- employment_contracts
- probationary_reviews
- compensation_records
- benefit_plans
- benefit_enrollments
- disciplinary_cases
- disciplinary_case_documents
- employee_grievances
- exit_interviews

### Government entities

- agency_positions
- plantilla_items
- staffing_patterns
- appointment_records
- personnel_actions
- qualification_standards
- hrmpsb_evaluations
- personal_data_sheet_records
- service_record_entries
- government_leave_cards
- performance_commitments
- competency_models
- competency_profiles
- competency_assessments
- competency_gaps
- saln_filings
- retirement_cases

### Philippine compliance entities

- statutory_sources
- statutory_rule_versions
- contribution_schedules
- tax_table_versions
- minimum_wage_orders
- payroll_policy_versions
- payroll_calculation_snapshots
- remittance_batches
- remittance_reconciliations
- statutory_form_versions
- compliance_validation_results

Use effective-from/effective-to dates where appropriate. Store source issuance, publication date, effectivity, verification status, approval and review history.

### Payroll data

Retain existing payroll schema and services. Ensure the logical model supports payroll periods and runs, employee results, earnings/deductions, employer and employee contributions, loans, journals, remittance batches, payslips, approvals, calculation snapshots and adjustment history.

## 6. Payroll engine integration

Maintain a documented contract between Laravel and Go. Laravel owns employee data, payroll configuration, policy resolution, orchestration, persistence, approvals, audit and reporting. Go executes calculation according to the contract. The PHP fallback must produce equivalent results for identical normalized inputs and rule versions.

Recommended flow:

1. Laravel loads approved employee and payroll inputs.
2. Laravel resolves effective statutory and sector policy versions.
3. Laravel creates a normalized calculation request.
4. Selected engine calculates the result.
5. Laravel validates response schema and calculation metadata.
6. Laravel persists a reproducible calculation snapshot.
7. Approvers review exceptions and reports.
8. Approved payroll posts to journal and remittance processes.
9. Payslips and evidence documents are generated.
10. Payroll is finalized and locked under the approved process.

The contract should specify schema version, currency, rounding policy, effective date, rule-version identifiers and engine version. Add parity and historical regression tests.

## 7. Workflow architecture

Use shared workflow infrastructure for sequential and parallel approvals, conditional routing, delegation, reassignment, escalation, rejection/resubmission, cancellation, supporting documents, comments and decision history.

Example private leave process:

```text
Employee request
  -> Supervisor review
  -> HR validation
  -> Authorized approval
  -> Leave balance update
  -> Employee notification
```

Example government personnel action:

```text
Personnel action initiated
  -> HR validation
  -> Supporting documents checked
  -> Authorized approval
  -> Personnel record updated
  -> Document generation and tracking
  -> Audit history
```

The workflow engine orchestrates steps. Domain policy services decide eligibility and applicable business rules.

## 8. Security and data protection

Implement or verify:

- Tenant-scoped queries, jobs, exports and authorization.
- Role- and permission-based access.
- Field-level restrictions for sensitive employee information.
- Restricted SALN and disciplinary-record access.
- Encryption for sensitive data where appropriate.
- Secure document storage and expiring access links.
- Audit events for sensitive views, edits, exports and approvals.
- Strong authentication for privileged users.
- Backup and restoration tests.
- Retention and secure disposal policies.
- Protection against insecure direct object references.
- Rate limits for sensitive endpoints.
- Automated cross-tenant access tests.

Payroll, SALN, disciplinary records and personal documents require particularly careful controls.

## 9. API architecture

Use versioned endpoints and document them with OpenAPI. Candidate resource groups:

```text
/api/v1/employees
/api/v1/organizations
/api/v1/attendance
/api/v1/leaves
/api/v1/payroll
/api/v1/payslips
/api/v1/documents
/api/v1/requests
/api/v1/workflows
```

Requirements include authentication, authorization, tenant-context enforcement, validation, pagination, consistent response structure, idempotency for sensitive writes, audit logging, rate limiting and versioning. Do not expose sensitive employee data through broad administrative endpoints.

## 10. Testing strategy

### Unit tests
- Payroll calculations and engine parity.
- Statutory contributions and tax.
- Leave entitlements.
- Employment policies.
- Government appointment validation.
- Competency assessment.
- Final-pay calculations.

### Feature tests
- Onboarding and employee requests.
- Leave approval.
- Payroll approval and posting.
- Personnel actions.
- SALN filing and restricted access.
- Employee document and payslip access.

### Security tests
- Cross-tenant data access.
- Unauthorized payslip and SALN access.
- Role escalation.
- Document access restrictions.
- API authorization.

### Regression and integration tests
- Historical statutory periods.
- Existing private and government workflows.
- Report/export compatibility.
- Go and PHP engines.
- Biometrics and accounting exports.

## 11. Documentation structure

Maintain and cross-link:

```text
docs/
  product/
    OPENHR-PH-ROADMAP.md
    HR-FEATURE-MATRIX.md
  architecture/
    HR-SYSTEM-ARCHITECTURE.md
    DOMAIN-BOUNDARIES.md
    PAYROLL-ENGINE-CONTRACT.md
    TENANCY-AND-SECURITY.md
  compliance/
    STATUTORY-SOURCE-REGISTER.md
    PHILIPPINE-PAYROLL-COMPLIANCE.md
    GOVERNMENT-HR-COMPLIANCE.md
  processes/
    HR-BUSINESS-PROCESSES.md
```

## 12. Implementation rule

Before implementing a feature, determine whether it is complete, partial, missing, missing UI, missing authorization, missing reporting, missing tests or missing compliance validation. Create implementation work only after repository inspection. The goal is a reliable, maintainable and auditable HR platform, not an unnecessary rewrite.
