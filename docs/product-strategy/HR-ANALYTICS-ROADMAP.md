# OpenHR PH — HR Analytics Roadmap

**Status:** Proposed roadmap building on the existing Workforce Analytics report.  
**Last updated:** 2026-12-14

## Current foundation

OpenHR PH already documents a tenant-scoped, read-only Workforce Analytics report. Its documented measures include active headcount, hires, separations, pending retirements, retirement forecasts, training completion, finalized reviews, attendance corrections, external claims, expiring certifications, and compliance-rule status/expiry.

This roadmap extends that foundation. It does not imply that future dashboards, forecasting, or AI analysis already exist.

## Goals

- Give HR and management a consistent view of workforce conditions.
- Make metric definitions, filters, and source data transparent.
- Support evidence-based workforce planning without presenting correlation as causation.
- Identify operational bottlenecks and data-quality problems.
- Preserve tenant isolation and access permissions in every report and export.

## Analytics domains

| Domain | Candidate measures |
| --- | --- |
| Workforce composition | Headcount by department, location, employment type, position, tenure band |
| Movement | Hires, separations, transfers, retention and turnover trends |
| Attendance | Absence patterns, lateness, overtime, correction volume, schedule coverage |
| Payroll cost | Gross pay, employer contributions, overtime cost, allowances, cost-center totals |
| Leave | Leave utilization, balances, pending requests, seasonal patterns |
| Recruitment | Requisition aging, stage conversion, time-to-fill where reliable data exists |
| Performance | Review completion, goal status, distribution summaries with safeguards |
| Learning | Enrollment, completion, certification coverage, expiring credentials |
| Compliance | Rule source coverage, upcoming effective dates, review status, unresolved gaps |
| Government HR | Plantilla occupancy, appointment and personnel-action workflow status, retirement pipeline |

Enable measures only where the underlying module is used and data is sufficiently complete.

## Phased roadmap

### Phase 1 — Metric definitions and trust
- Create a metric catalog with business definition, calculation, owner, source entities, filters, refresh behavior, and permissions.
- Standardize date ranges and as-of-date behavior.
- Add data freshness indicators and explain exclusions.
- Validate calculations against operational records and approved payroll reports.
- Add tenant-isolation and role-visibility tests.

### Phase 2 — Operational dashboards
- Department and location breakdowns.
- Headcount movement trends.
- Attendance and leave trends.
- Payroll cost summaries by approved dimensions.
- Recruitment, performance, and learning dashboards where modules are enabled.
- Drill-through to authorized source records.

### Phase 3 — Planning and scenario tools
- Headcount and retirement scenario planning.
- Staffing and skills-gap tracking.
- Budget and payroll-cost scenarios.
- Hiring pipeline capacity planning.

Scenario outputs must be labeled as assumptions, not predictions or guarantees. Users must be able to inspect and change assumptions.

### Phase 4 — Assisted insight
- Plain-language summaries of selected reports.
- Suggested data-quality checks.
- Explanations of metric movement with links to underlying records.
- Optional anomaly flags using documented rules before statistical models.

AI narratives must not invent causes. They should distinguish observed changes from hypotheses and show the data and period used.

## Metric governance

Each metric should have a stable identifier and display name; business definition and calculation; owner and audience; source entities and inclusion/exclusion rules; time zone and effective-date behavior; aggregation and suppression rules; access policy; test cases and reconciliation evidence; version and change history.

Changes to a metric definition should be versioned. Historical reports should make the applied definition clear where a change materially affects interpretation.

## Privacy and access controls

- Always scope queries to the active company/tenant.
- Apply permissions before aggregation and drill-through.
- Avoid exposing sensitive individual-level data in executive dashboards.
- Use minimum group-size thresholds or suppression for sensitive breakdowns.
- Restrict compensation and other sensitive attributes by role.
- Ensure exports enforce the same rules as on-screen reports.
- Test caches, scheduled reports, and queued exports for tenant leakage.

## Technical approach

Prefer reusable query/service objects for metric definitions rather than embedding business logic in dashboard components. Keep the existing Laravel application and database as the source of truth initially. Introduce a separate analytics store only when measured workload, reporting latency, or operational isolation justifies it.

Potential components include a metric registry, tenant-aware query services, dashboard/export layer, scheduled aggregate snapshots where needed, data-quality checks, and audit events for sensitive report access.

Do not introduce a data warehouse or streaming platform solely for architectural fashion.

## Acceptance criteria

- Every published metric has a documented definition and owner.
- Results reconcile with source records for representative test cases.
- Tenant and permission tests cover dashboard, drill-through, export, and scheduled jobs.
- Reports show date range, filters, and freshness.
- Users can distinguish actuals, estimates, and scenarios.
- Sensitive groups are protected from re-identification.
- Performance is measured against representative company sizes.

## Initial backlog

1. Inventory current Workforce Analytics query and metrics.
2. Create metric catalog and ownership.
3. Add data freshness and filter context.
4. Add department/location and movement trends.
5. Add payroll cost analytics with role restrictions.
6. Add metric reconciliation and tenant-isolation tests.
7. Define suppression policy for sensitive breakdowns.
8. Evaluate demand before adding forecasting or external analytics infrastructure.
