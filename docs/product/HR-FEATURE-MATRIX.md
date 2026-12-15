# OpenHR PH — HR Feature Matrix

**Scope:** Shared platform, Philippine private sector and Philippine government sector  
**Purpose:** Feature planning and repository gap validation

## Status legend

- **Existing foundation:** represented in repository code or documentation; completeness must still be validated.
- **Enhancement:** existing capability needs broader workflow, UX, reporting, security or test coverage.
- **Verify / new:** confirm code-level presence before deciding whether implementation is new.
- **Priority:** P0 critical payroll/compliance; P1 essential lifecycle; P2 sector completeness; P3 advanced; P4 future integrations/AI.

This matrix is a planning document, not a claim that every item marked verify/new is absent.

## 1. Shared platform

| Feature | Planning status | Priority |
|---|---|---|
| Employee master records and 201 | Existing foundation / enhancement | P1 |
| Multi-company tenancy | Existing foundation / verify isolation | P0 |
| User, role and permission management | Existing foundation / enhancement | P0 |
| Audit trails | Existing foundation / enhancement | P0 |
| Workflow and approvals | Existing foundation / enhancement | P1 |
| Notifications and reminders | Enhancement | P1 |
| Employee self-service | Existing foundation / enhancement | P1 |
| Employee payslip access | Verify / enhancement | P1 |
| Employee tax-document access | Verify / enhancement | P1 |
| Employee loans and deduction visibility | Verify / enhancement | P2 |
| COE and employment verification requests | Verify / new | P1 |
| Employee document upload and expiry tracking | Existing foundation / enhancement | P1 |
| Policy and document acknowledgment | Enhancement | P2 |
| Employee profile update requests | Enhancement | P1 |
| Onboarding and offboarding | Existing foundation / enhancement | P1 |
| Clearance and asset return | Verify / enhancement | P1 |
| Employee request history | Enhancement | P1 |
| HR dashboards and workforce analytics | Existing foundation / enhancement | P2 |
| Versioned public API | Enhancement | P3 |
| Responsive employee portal | Enhancement | P1 |

## 2. Private-sector HRIS

### Recruitment and onboarding

| Feature | Planning status | Priority |
|---|---|---|
| Job requisitions | Existing foundation / verify | P2 |
| Job postings | Verify | P2 |
| Candidate application portal | Verify / new | P2 |
| Candidate pipeline | Existing foundation / enhancement | P2 |
| Interview scheduling | Enhancement | P2 |
| Candidate evaluation | Enhancement | P2 |
| Offer management | Verify / enhancement | P2 |
| Pre-employment documents | Existing foundation / enhancement | P1 |
| Onboarding checklist | Existing foundation / enhancement | P1 |
| Probationary evaluation | Enhancement | P2 |

### Employment and employee relations

| Feature | Planning status | Priority |
|---|---|---|
| Employment contracts | Existing foundation / enhancement | P2 |
| Employment status and history | Existing foundation | P1 |
| Regularization | Existing foundation / enhancement | P2 |
| Promotion and transfer | Existing foundation / enhancement | P2 |
| Compensation history | Enhancement | P2 |
| Job descriptions and position profiles | Enhancement | P2 |
| Disciplinary case management | Verify / new | P2 |
| Employee grievance management | Verify / new | P3 |
| Employee relations records | Enhancement | P3 |

### Time, leave and payroll

| Feature | Planning status | Priority |
|---|---|---|
| Attendance and timesheets | Existing foundation | P0 |
| Biometric integrations | Existing foundation / enhancement | P1 |
| Shift and schedule management | Existing foundation | P1 |
| Overtime and undertime | Existing foundation / compliance verification | P0 |
| Leave management | Existing foundation / compliance verification | P0 |
| Leave accrual and policy configuration | Enhancement | P1 |
| Payroll computation | Existing foundation | P0 |
| Statutory contributions | Existing foundation / compliance verification | P0 |
| Loans and deductions | Existing foundation / enhancement | P0 |
| Payroll journal | Existing foundation | P0 |
| Payroll remittance and reconciliation | Existing foundation / enhancement | P0 |
| Prescribed BIR forms | Enhancement | P0 |
| Final pay | Enhancement | P0 |
| Employee payslip access | Verify / enhancement | P1 |

### Development and retention

| Feature | Planning status | Priority |
|---|---|---|
| Performance reviews and goals | Existing foundation / enhancement | P2 |
| Training management | Existing foundation / enhancement | P2 |
| Competency management | Enhancement | P3 |
| Benefits plans and enrollment | Verify / enhancement | P2 |
| Compensation and salary review | Verify / new | P3 |
| Succession planning | Verify / new | P4 |
| Exit interviews | Enhancement | P2 |
| Turnover analytics | Enhancement | P3 |
| Labor-cost reporting | Enhancement | P2 |

## 3. Government-sector HRMIS

### Organization and positions

| Feature | Planning status | Priority |
|---|---|---|
| Agency and organizational structure | Existing foundation / enhancement | P2 |
| Office, division and section hierarchy | Existing foundation / enhancement | P2 |
| Plantilla positions | Existing foundation / enhancement | P1 |
| Authorized and occupied positions | Enhancement | P1 |
| Vacancy monitoring | Enhancement | P2 |
| Salary grade and step management | Existing foundation / verify | P1 |
| Staffing-pattern management | Enhancement | P1 |
| Personnel Services data support | Verify / enhancement | P2 |

### Recruitment, appointments and personnel actions

| Feature | Planning status | Priority |
|---|---|---|
| Vacancies and applicants | Existing foundation / enhancement | P2 |
| Qualification standards | Enhancement | P2 |
| Competency-based selection | Verify / enhancement | P2 |
| HRMPSB workflow and records | Existing foundation / enhancement | P2 |
| Appointment processing | Existing foundation / enhancement | P1 |
| Appointment document checklist | Enhancement | P1 |
| Appointment tracking | Enhancement | P2 |
| PDS | Existing foundation | P1 |
| Service records | Existing foundation / enhancement | P1 |
| Promotion and transfer | Existing foundation / enhancement | P1 |
| Reassignment, detail and designation | Verify / enhancement | P2 |
| NOSA and NOSI | Existing foundation / verify | P2 |
| Separation and retirement | Existing foundation / enhancement | P1 |

### Leave, benefits and payroll

| Feature | Planning status | Priority |
|---|---|---|
| Government leave types | Existing foundation / verify | P0 |
| Leave cards | Existing foundation / enhancement | P1 |
| Leave entitlement validation | Enhancement | P0 |
| Leave monetization | Verify / enhancement | P2 |
| Terminal leave | Verify / enhancement | P2 |
| COC and CTO | Verify | P2 |
| Government overtime rules | Verify | P0 |
| Government night differential | Verify | P0 |
| PERA, RATA and other allowances | Existing foundation / verify | P1 |
| GSIS contributions | Existing foundation / verify | P0 |
| Government PhilHealth and Pag-IBIG | Existing foundation / verify | P0 |
| Payroll and remittance | Existing foundation / enhancement | P0 |
| Retirement computations and documents | Enhancement / verify | P2 |

### Performance, competency and development

| Feature | Planning status | Priority |
|---|---|---|
| OPCR | Existing foundation / verify | P2 |
| DPCR | Verify / enhancement | P2 |
| IPCR | Existing foundation / verify | P2 |
| Performance rating and approval workflow | Existing foundation / enhancement | P2 |
| Core, leadership and functional competencies | Verify / enhancement | P2 |
| Position competency profiles | Verify / new | P2 |
| Competency assessments | Enhancement | P2 |
| Competency gap analysis | Enhancement | P3 |
| Learning and development plans | Existing foundation / enhancement | P2 |
| PRAISE and rewards | Verify | P3 |
| Succession and career development | Verify / new | P4 |

### Government compliance and reporting

| Feature | Planning status | Priority |
|---|---|---|
| Dedicated SALN filing workflow | Verify / new | P1 |
| SALN deadline and submission tracking | Verify / new | P1 |
| SALN restricted document access | Verify / new | P1 |
| CSC prescribed forms | Enhancement | P1 |
| Appointment and personnel movement reports | Enhancement | P2 |
| Plantilla and vacancy reports | Enhancement | P1 |
| Leave reports | Existing foundation / enhancement | P1 |
| Training and performance reports | Enhancement | P2 |
| COA report outputs | Verify / enhancement | P2 |
| DBM personnel data outputs | Verify / enhancement | P2 |
| Agency-specific forms and reports | Configurable enhancement | P3 |

## 4. Mandatory feature-gap validation

Before opening a development issue, inspect the repository for the relevant migrations, models, services, routes, policies, Livewire components, exports, documentation and automated tests.

Classify the actual gap as one or more of:

- Missing domain capability.
- Incomplete business workflow.
- Missing or incomplete UI.
- Missing authorization or tenant isolation.
- Missing report, export or prescribed form.
- Missing audit history.
- Missing tests.
- Compliance rule not verified against primary sources.

Reuse existing domain services and data structures wherever possible. Do not create duplicate modules or tables just because a feature appears in this matrix.
