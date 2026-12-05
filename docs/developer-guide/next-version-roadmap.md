# OpenHR PH — Next-Version Product Roadmap

> **Status:** Proposed roadmap. Items below are planned work, not a claim that they are already implemented. Priorities and release dates should be confirmed after a code-level gap audit.

## Product direction

Evolve OpenHR PH from an open-source Philippine HRIS and payroll platform into a modular, AI-assisted Human Resource Management System for private organisations and Philippine government agencies. Build on the current application; do not duplicate existing modules.

## Existing capabilities to reuse

The current product already documents employee and organisation records, attendance, leave, payroll, private recruitment-to-hire and employment workflows, government plantilla and personnel-action workflows, performance reviews, learning and certifications, retirement, compliance, employee self-service, and a tenant-scoped workforce analytics report. These should be audited against the current default branch and tests before implementation. Treat this as a planning baseline, not a code-level verification.

## Roadmap principles

1. Audit existing modules, migrations, services, permissions, reports, and tests before building.
2. Preserve separate private-sector and government workflows, with shared foundations where appropriate.
3. Use the existing optional-module, dependency, permission, and company-visibility mechanisms.
4. Document KPI definitions, data sources, filters, and calculations.
5. AI assists and recommends; authorised people make employment decisions.
6. Enforce tenant isolation, least-privilege access, auditability, privacy, and data minimisation.
7. Keep AI provider-neutral and allow installations to disable AI without affecting core HRIS or payroll.
8. Validate Philippine compliance content against current authoritative sources and qualified review.

## Proposed release phases

### Phase 0 — Product and data foundation
**Priority: P0 | Prerequisite**
- Inventory current HR modules, database entities, services, permissions, reports, and automated tests.
- Mark each roadmap item as existing, partial, missing, or needing redesign.
- Define HR KPIs and identify data quality gaps and historical-data limitations.
- Define analytics access boundaries and AI governance: permitted use cases, prohibited decisions, human review, retention, and provider configuration.
- Approve privacy and security requirements before AI features access employee data.

**Acceptance:** reviewed feature-gap matrix; documented KPI definitions and tests; approved security, privacy, and AI governance requirements.

### Phase 1 — HR analytics and management intelligence
**Priority: P0**
- Enhance the existing Workforce Analytics report rather than creating a duplicate.
- Headcount by company, department, location, position, employment type, and sector.
- Hiring, separation, turnover, retention, attendance, absenteeism, lateness, overtime, and leave trends.
- Permission-controlled payroll and workforce cost summaries.
- Recruitment funnel, time-to-fill, performance-review, training, certification, retirement, and compliance indicators.
- Filters, authorised drill-down, exportable reports, and scheduled delivery.

**Acceptance:** tested KPI calculations; tenant-scoped and permission-checked summaries and drill-downs; reconciliation against source records; sensitive compensation and performance data protected.

### Phase 2 — AI HR assistant and document productivity
**Priority: P0**
- Answer questions using approved HR policies and procedures, with source references.
- Employee self-service answers for the signed-in employee's own permitted leave, payslip, and HR information.
- HR officer summaries of pending requests, workforce metrics, and operational backlogs.
- Natural-language report requests mapped only to approved, predefined report queries.
- Draft HR letters, notices, job descriptions, interview guides, and routine documents from approved templates.
- Summarise documents for authorised reviewers; provide feedback and escalation to a human HR officer.
- Add provider settings, quotas, usage controls, opt-out, and an installation-level disable switch.

**Guardrails:** AI must not bypass Laravel policies, permissions, tenant boundaries, or company boundaries. Minimise and redact data before external processing. Never allow AI to autonomously hire, reject, rank for final selection, promote, discipline, terminate, or set compensation. Generated documents remain drafts until approved. Log request and action metadata without unnecessarily retaining sensitive prompts or responses.

**Acceptance:** tenant-isolation and permission tests for every AI data path; policy answers cite approved sources and admit uncertainty; generated content requires human approval; core HRIS works when AI is disabled.

### Phase 3 — Performance, competency, and development
**Priority: P1**
- Configurable competency libraries by role, position, department, and sector.
- Employee skills profiles, proficiency levels, and skills-gap analysis.
- Individual Development Plans linked to performance and competency gaps.
- Training needs analysis, recommendations, calendar, budgets, attendance, completion, assessment, and effectiveness.
- Align organisational and individual goals; improve review templates, coaching, calibration, acknowledgement, and improvement plans.
- AI-assisted feedback and development suggestions, always reviewed by a manager.
- Private-sector support for business goals, probation, and regularisation reviews.
- Government support for competency-based HR and applicable OPCR/IPCR processes, with configurable agency rules.

**Acceptance:** linked competency, performance, and learning records; sector-specific workflows; role-appropriate access to employee and manager records.

### Phase 4 — Strategic workforce planning and succession
**Priority: P1**
- Position, vacancy, and staffing plans by department and planning period.
- Current-versus-required staffing analysis and workforce demand scenarios.
- Workforce cost projections using authorised compensation data.
- Retirement eligibility and expected vacancy planning, with assumptions shown.
- Critical-role identification, succession plans, successor readiness, and development actions with restricted access.
- Government plantilla and position planning; private-sector organisational growth and staffing plans.

**Acceptance:** forecasts disclose assumptions, source data, period, and limitations; forecasts cannot alter plantilla or employee records; succession data has dedicated permissions and audit events.

### Phase 5 — Recruitment intelligence and employee experience
**Priority: P1/P2**
- Improve job requisitions, approvals, candidate pipeline, funnel, and time-to-fill analytics.
- Resume/document extraction into reviewable candidate fields.
- Explainable skills-to-role matching as decision support, plus interview-plan and question drafting.
- Candidate communications, interview scheduling, consent, retention, and deletion controls.
- Employee engagement and pulse surveys, safe aggregation thresholds, feedback, action plans, recognition, and service milestones.
- Onboarding progress and new-hire experience feedback.

**Guardrails:** AI matching is explainable and reviewable, never the sole basis for selection or rejection. Do not infer protected or sensitive traits. Do not describe small-group survey results as anonymous if respondents could be identified.

### Phase 6 — Predictive analytics and advanced intelligence
**Priority: P2 | After data quality and governance mature**
- Aggregate workforce demand, vacancy, retirement, replacement, attendance, and workforce-cost forecasting.
- Training demand forecasts, department-level trend alerts, and scenario comparisons.
- Show assumptions, uncertainty, limitations, and recommended questions/actions for HR review.

**Guardrails:** start with aggregate and scenario-based analytics. Do not label individual employees as likely to resign, underperform, or be absent for automated employment action. Evaluate accuracy, bias, drift, and data quality before production use. Provide manual override and disable controls.

## Sector coverage

| Capability | Shared foundation | Private-sector application | Government application |
|---|---|---|---|
| HR analytics | KPI and reporting engine | Business and workforce KPIs | Agency and service KPIs |
| AI assistant | Approved knowledge and access controls | Company policies and employee self-service | CSC and agency-approved knowledge |
| Performance | Review and goal engine | Business goals and reviews | OPCR/IPCR and agency processes |
| Competency and learning | Skills, training, development plans | Role-based competencies and training needs | Government competency frameworks and agency development |
| Workforce planning | Scenario and position planning | Staffing and cost plans | Plantilla and position planning |
| Recruitment | Shared workflow components | Applicant pipeline and hiring | Government-specific selection workflows |
| Engagement | Survey and feedback engine | Engagement and retention | Employee feedback and service experience |
| Predictive analytics | Shared aggregate engine | Business workforce scenarios | Staffing and retirement scenarios |

## Suggested module boundaries

Use the existing module catalogue and verify final keys and dependencies against the current HrModule enum before implementation.

- **HR Intelligence:** analytics dashboards, KPI definitions, scheduled reports.
- **AI Assistant:** policy Q&A, employee self-service assistant, document drafting, report assistance.
- **Competency Management:** competency libraries, skills profiles, gap analysis.
- **Talent Development:** development plans, training recommendations, learning effectiveness.
- **Workforce Planning:** staffing plans, position forecasts, succession planning.
- **Engagement:** surveys, feedback, recognition.
- **Recruitment Intelligence:** candidate parsing, matching assistance, funnel analytics.
- **Predictive Analytics:** aggregate forecasting and scenario analysis.

Keep existing recruitment, performance, learning, compliance, retirement, and analytics functionality in place. Extend or refactor only where the gap audit demonstrates a need.

## Technical implementation guidance

- Keep KPI calculations and business rules in tested Laravel services, not prompts or UI components.
- Use queued jobs for expensive aggregation, document processing, and AI tasks.
- Use tenant-scoped aggregates or reporting tables where query volume requires them, with refresh and reconciliation rules.
- Keep a source trail from each KPI or AI insight to its report definition and permitted records.
- Use provider adapters for LLMs and embeddings; support local/no-AI operation.
- Treat retrieved documents and model output as untrusted; validate structured output before use.
- Keep secrets out of source control and provide installation-level and appropriate company-level controls.
- Test tenant isolation, permissions, data minimisation, prompt injection, unsafe output, provider outages, and failure handling.
- Ensure optional modules can be disabled without deleting user data.

## Definition of done

Every roadmap feature must have approved requirements and sector applicability; documented permissions, privacy classification, and audit requirements; architecture consistent with the existing application; automated tests including tenant isolation; updated user and developer documentation; upgrade considerations; accessibility/usability review; and module-toggle behaviour where applicable.

## Recommended sequencing

1. Complete Phase 0 and deliver Phase 1 analytics.
2. Deliver Phase 2 AI assistance, initially limited to approved policy knowledge, safe employee self-service, and draft generation.
3. Expand Phase 3 competency and development, then Phase 4 workforce planning.
4. Improve Phase 5 recruitment and engagement.
5. Deliver Phase 6 predictive analytics only after data quality, governance, and validation are mature.

This roadmap is capability-based, not date-based. Assign release dates after the gap audit, effort estimates, and maintainer-capacity review.