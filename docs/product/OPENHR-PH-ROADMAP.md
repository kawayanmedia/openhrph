# OpenHR PH — Future Development Roadmap

**Scope:** Philippine private-sector HRIS and government-sector HRMIS  
**Objective:** Evolve OpenHR PH into a complete, auditable HR and payroll platform  
**Status:** Proposed roadmap; not a statement that listed features are absent

## Product direction

Build one shared platform with two complete sector experiences. Reuse identity, tenancy, employee records, documents, workflows, audit history, notifications, reporting and employee self-service. Keep sector-specific employment policies, approvals, statutory rules, forms and reports separate.

## Roadmap principles

1. Extend existing repository capabilities; do not rebuild working modules.
2. Verify every proposed gap against models, migrations, services, routes, policies, UI, reports and tests before creating implementation work.
3. Prioritize payroll correctness, data protection and compliance before feature breadth.
4. Make statutory and sector rules effective-dated, source-backed and auditable.
5. Require human review for consequential HR decisions and AI-assisted outputs.

## Phase 0 — Repository validation and planning

- [ ] Inventory existing modules and map each roadmap item to its implementation.
- [ ] Classify each item: complete, partial, missing, UI gap, report gap, authorization gap, test gap or compliance gap.
- [ ] Record existing routes, models, migrations, services, Livewire components and test coverage.
- [ ] Identify duplicate or overlapping functionality before designing new tables.
- [ ] Establish issue labels for sector, priority, module and work type.
- [ ] Create a compliance source register with issuance, effective date, affected rules, verification status and test cases.

**Exit criteria:** No implementation ticket is created solely from this roadmap without repository-level verification.

## Phase 1 — Payroll reliability and Philippine compliance (P0)

Existing payroll engine, PHP fallback, statutory tables, journal, remittance working papers and evidence-pack capabilities should be retained and improved.

- [ ] Complete configured tardiness deductions.
- [ ] Complete configured overbreak deductions.
- [ ] Complete final-pay settlement controls, including applicable statutory deadlines.
- [ ] Implement documented employee authorization and applicable limits for deductions.
- [ ] Resolve payroll rounding differences and document rounding policy.
- [ ] Validate minimum wage using work location and applicable wage classification.
- [ ] Complete prescribed BIR Form 2316 and 1601-C outputs and validation.
- [ ] Review SSS, PhilHealth, Pag-IBIG and GSIS remittance formats and reconciliation.
- [ ] Add pre-finalization validation and exception reports.
- [ ] Preserve calculation inputs, engine version, rule versions, approvals and result snapshots.
- [ ] Add Go/PHP parity tests and historical-period regression tests.
- [ ] Ensure payroll register, journal, remittances and payslips reconcile.

**Exit criteria:** A payroll run is reproducible, auditable and reconcilable; critical validation failures block finalization.

## Phase 2 — Shared HR lifecycle and employee experience (P1)

- [ ] Verify and complete employee self-service profile updates.
- [ ] Verify employee-facing payslip access; implement if the existing portal does not provide it.
- [ ] Provide employee access to applicable tax documents.
- [ ] Provide appropriate visibility into loans and deductions.
- [ ] Add COE/employment verification request workflow.
- [ ] Improve document uploads, expiry tracking and acknowledgments.
- [ ] Complete onboarding requirements and task checklists.
- [ ] Complete offboarding, clearance and asset-return workflows.
- [ ] Add exit interview and account-deactivation controls.
- [ ] Improve workflow delegation, escalation, reminders and request history.
- [ ] Ensure the employee portal is responsive and accessible on mobile browsers.

## Phase 3 — Government HRMIS completion (P1/P2)

- [ ] Complete plantilla position lifecycle and vacancy monitoring.
- [ ] Improve agency, office, division and unit structures.
- [ ] Connect authorized positions, occupants, salary grade/step and staffing-pattern data.
- [ ] Complete recruitment, qualification standards and HRMPSB documentation workflows.
- [ ] Complete appointment document checklists, approvals and tracking.
- [ ] Complete PDS, service-record and personnel-action history.
- [ ] Verify government leave entitlements, leave cards, monetization and terminal leave.
- [ ] Complete OPCR, DPCR and IPCR planning, review, approval and reporting.
- [ ] Implement or complete competency-based HRM, including position profiles and gap analysis.
- [ ] Implement a dedicated SALN filing and compliance workflow with restricted access.
- [ ] Improve government learning and development planning.
- [ ] Complete retirement and separation case management.
- [ ] Validate CSC, DBM, COA and agency-specific reports against current primary sources.

## Phase 4 — Private-sector HRIS completion (P1/P2)

- [ ] Verify and complete job requisitions, postings and applicant pipeline.
- [ ] Add or complete candidate-facing application portal.
- [ ] Improve interview scheduling, evaluation and offer management.
- [ ] Complete onboarding, probationary evaluation and regularization workflows.
- [ ] Improve employment contracts and compensation history.
- [ ] Improve benefits plans, eligibility and enrollment.
- [ ] Add compensation review and salary adjustment approval cycles.
- [ ] Complete performance, goals and development workflows.
- [ ] Add auditable disciplinary case management: incident, notices, response, investigation, decision and appeal/review where applicable.
- [ ] Add employee grievance and relations case tracking.
- [ ] Improve separation, clearance, exit interview and final-pay coordination.
- [ ] Add labor-cost reporting by department, branch, project or cost center.
- [ ] Improve workforce planning and turnover analytics.

## Phase 5 — Integrations, analytics and AI (P3/P4)

- [ ] Improve biometric integrations and import monitoring.
- [ ] Add accounting and journal integrations.
- [ ] Add bank disbursement-file support where applicable.
- [ ] Publish versioned API and OpenAPI documentation.
- [ ] Integrate document-signing providers.
- [ ] Evaluate recruitment/job-board integrations.
- [ ] Add workforce and labor-cost analytics.
- [ ] Add a policy assistant grounded in approved customer policies and verified official sources.
- [ ] Add payroll anomaly detection and pre-processing assistance.
- [ ] Add permission-aware HR search and document drafting assistance.

AI must not independently approve payroll, make final hiring or disciplinary decisions, or bypass authorization and privacy controls.

## Release milestones

| Milestone | Outcome |
|---|---|
| A | Payroll reliability and compliance foundation |
| B | Shared employee experience and lifecycle |
| C | Government HRMIS workflows |
| D | Private HRIS workflows |
| E | Integrations, analytics and governed AI |

## Definition of done

A feature is complete only when database changes, domain logic, authorization, tenant isolation, UI, audit history, reports/exports, automated tests and user/developer documentation are addressed. Compliance features also require verified primary-source references and effective dates.

## Product principle

Prioritize complete, connected business processes over raw feature count. OpenHR PH should be dependable for daily HR operations, not merely broad in its module list.
