# OpenHR PH Database Audit

**Audit date:** 2026-12-25  
**Repository:** `kawayanmedia/openhrph`  
**Scope:** Migration inventory and static review of core organization, user access, employee, attendance, compensation, payroll, statutory, tenancy, audit, leave ledger, workflow, remittance, and payroll snapshot schema/migration patterns.  
**Method:** Source-level inspection of migration definitions and index/constraint declarations. No live database, production data, EXPLAIN plans, or CI migration execution was available during this review.

## Executive summary

The project has a meaningful base of tenant-scoped and workload-oriented indexes, and newer subsystems generally include more purposeful composite indexes and uniqueness constraints. However, the migration history still has material enterprise-readiness risks.

**Overall status: Needs remediation before production-grade multi-tenant enterprise use.**

The highest-risk issues are tenant backfill semantics and non-failing tenant nullability enforcement. There are also referential-integrity gaps, mismatched key types, uniqueness gaps in legacy employee/payroll structures, and migration rollback/replay concerns. Indexing should be tuned using query traces and query plans rather than indiscriminately adding indexes.

## Findings

### P0/P1 — Tenant backfills can assign legacy/orphan data to a default company

**Evidence:** `2026_11_02_120100_backfill_tenancy_fallbacks.php` and `2026_11_02_120200_backfill_tenancy_orphans.php`.

- Orphan rows in selected tables are assigned to the lowest-ID company (`companies.orderBy('id')->value('id')`).
- Fallbacks include employee-linked tables and standalone records.
- Leave types are inferred using `MIN(leave_requests.company_id)`, which can collapse ambiguous shared/tenant data into one tenant.
- Some catalogue rows are cloned across companies. The migration does not demonstrate a business-rule-safe classification of global vs tenant-owned records.

**Risk:** Data can be attributed to the wrong tenant, causing cross-company data visibility or incorrect HR/payroll records. Log warnings do not make an ambiguous assignment safe.

**Recommendation:** Replace default-tenant assignment with a preflight report and explicit deterministic mapping. Stop migration when ambiguous/unmapped records remain. Define global catalogue semantics explicitly and test each backfill with fixtures for multi-company cases. Never silently assign orphaned business records to a tenant.

### P1 — Tenant NOT NULL enforcement can fail silently

**Evidence:** `2026_11_02_120300_enforce_tenant_not_null.php`.

- The migration only runs its enforcement on MySQL.
- It skips tables with NULL company IDs.
- It catches `Throwable`, logs a warning, and continues; Laravel can therefore mark the migration successful even if one or more tenant columns remain nullable.

**Risk:** The schema may not enforce the tenant invariant despite a successful migration record.

**Recommendation:** Add a separate forward migration/preflight that fails loudly when tenant-owned rows are NULL or when ALTER fails. Maintain a documented list of intentionally global tables. Validate schema state after migration. For other database engines, either implement supported enforcement or explicitly document the unsupported guarantee.

### P1 — Foreign-key / referential integrity is insufficiently expressed in reviewed schema

**Evidence:** Reviewed legacy and newer migration definitions rely heavily on integer ID columns and indexes; no `foreign()` / `constrained()` declarations were found in repository code search during this pass.

Examples of relationships needing explicit validation include employee-to-company, payroll-to-group, payroll-detail-to-payroll/employee, attendance-to-employee/timesheet, leave-ledger-to-employee/leave-type, workflow child rows, and journal-entry lines.

**Risk:** Orphaned rows, invalid cross-tenant references, deletion inconsistencies, and silent corruption.

**Recommendation:** Inventory relations from Eloquent models and application behavior. Add constraints incrementally only after orphan detection and type reconciliation. Prefer restrictive deletes for payroll/audit ledgers; use cascade only where data-retention rules permit it. Composite tenant-aware constraints may be needed to prevent child records referencing parent entities in another company.

### P1 — Key type/sign consistency is inconsistent

Examples from inspected migrations:
- `companies.id` is `increments` (unsigned INT), while `company_user.company_id` is unsigned BIGINT.
- Employee ID definitions vary between `id()` (BIGINT) and legacy integer columns.
- Newer tables commonly use unsigned BIGINT company/employee/payroll identifiers while older tables use signed INT.
- Some employee identifiers are stored as strings in related tables (e.g. schedule assignment employee_id).

**Risk:** Foreign-key creation can fail; implicit conversions may degrade joins and index usage; application values can overflow legacy INT at large scale.

**Recommendation:** Publish a canonical key type standard and create a phased migration plan. Do not change deployed column types in place without checking data range, constraints, index size, and engine locking.

### P1 — Payroll run uniqueness can be bypassed when payroll_date is NULL

**Evidence:** `2026_11_21_000500_add_unique_payroll_run_index.php` adds unique key `company_id, payroll_group_id, payroll_date, type`; the base `payrolls.payroll_date` column is nullable.

**Risk:** On MySQL, unique indexes permit multiple rows with NULL in a nullable indexed component. The constraint therefore does not guarantee one run per company/group/date/type for null-date rows.

**Recommendation:** Decide whether payroll_date must be required for finalized/regular runs. Clean existing duplicates, then enforce requiredness for relevant run types or use an engine-appropriate uniqueness strategy. Add regression tests for NULL-date duplicate attempts.

### P1 — Payroll detail duplicate employee rows are not prevented by a uniqueness constraint

**Evidence:** Base `payroll_details` has a non-unique index on `company_id, payroll_id, employee_id`.

**Risk:** Duplicate payroll detail rows for the same employee/run can be stored if application-level protection races or fails.

**Recommendation:** Confirm the domain invariant. If one detail per employee per payroll is intended, inspect and remediate duplicates, then add a unique key (consider soft-delete behavior and engine support). Add concurrency tests.

### P2 — Employee number is not unique within tenant

**Evidence:** `employees` has a standalone non-unique `employee_number` index. Company-scoped composite index exists for payroll group/office/department but not employee number.

**Risk:** Tenant employee lookup can be slower; duplicate employee numbers can create ambiguity in payroll and HR operations.

**Recommendation:** Confirm whether employee number must be unique per company. If yes, backfill/resolve duplicates and implement tenant-scoped uniqueness, accounting for nullable values and soft-deleted employees. Candidate index is `(company_id, employee_number)`; PR #44 proposes this non-unique form until the invariant/data is verified.

### P2 — Indexes on large/high-write tables require query-plan validation

Existing purposeful indexes include timesheets `(company_id, employee_id, log_date)`, attendance punches workday and timesheet lookup indexes, payroll attendance snapshot employee/date lookup, leave ledger employee/year, workflow task queue filters, and remittance status/due-date indexes.

**Risk:** Some tables have both single-column and composite indexes; unused/redundant indexes add write overhead and storage. A schema-only audit cannot prove whether an index is used or selective.

**Recommendation:** Capture slow query log / performance schema (or equivalent), inspect `EXPLAIN` / `EXPLAIN ANALYZE` for key employee, attendance, payroll, payslip, remittance, leave, and workflow queries. Drop indexes only after measuring and confirming no other query path depends on them. Review candidate additions from PR #44 with this evidence.

### P2 — Migration replay/idempotency and rollback safety are uneven

- Several initial create migrations use `Schema::hasTable` guards, but later alter migrations vary in guards and may attempt to add an index/column that already exists on a partially upgraded database.
- Tenancy migration rollback drops the company_id column and only explicitly drops single-column indexes on that column; composite indexes may be left in the schema on engines that reject dropping indexed columns.
- Backfill migrations have irreversible `down()` methods (no-op), which is understandable for data changes but should be declared as such and supported by a backup/restore plan.
- Some table alterations involve many schema operations in one migration. MySQL DDL may implicitly commit, so partial application can occur if a later statement fails.

**Recommendation:** Exercise clean install, upgrade from supported prior versions, rollback where reversible, and rerun/idempotency behavior against the production DB engine. Keep DDL operations focused. For irreversible data migrations, document no-op rollback and require a tested backup/restore procedure.

### P2 — Money and rate storage should be standardized

Reviewed schemas mix integer values, BIGINT centavos in newer payroll ledgers, and DOUBLE/decimal or string-encoded monetary/rate fields in older tables (e.g. position basic_pay, compensation amount, some contribution tables).

**Risk:** Precision, unit, and casting differences can yield inconsistent monetary arithmetic and reporting.

**Recommendation:** Define canonical monetary storage (integer centavos or DECIMAL with explicit scale), rates as DECIMAL, units per field, and migrate incrementally with parity checks. Avoid floating-point types for money.

### P2 — Indexing of tenant-owned settings/catalogue tables is uneven

Some tenant-scoped tables have only `company_id` index while common lookup pairs (e.g. company + code/name/status/effective date) are not consistently represented. The appropriate index depends on query filters/order and uniqueness semantics.

**Recommendation:** Audit model/query patterns and add composite indexes where predicates use tenant ID with a selective secondary key. Avoid speculative indexes without workload evidence.

## Index and integrity recommendations by subsystem

| Subsystem | Recommendation |
|---|---|
| Employees | Verify company-scoped employee number uniqueness; assess company/user_id and company/status/department query indexes |
| Payroll runs | Enforce valid payroll_date for relevant run types; verify unique run key semantics and status/date reporting indexes |
| Payroll details | Verify one employee detail per payroll run; use unique key if domain invariant is confirmed |
| Attendance | Retain company/employee/date index; benchmark punch-ledger date, employee and timesheet paths |
| Leave ledger/balances | Existing employee/type/year composite and uniqueness are good; validate transaction/concurrency semantics |
| Workflow | Existing company/status/assignee indexes are appropriate candidates; validate pending queue plans |
| Audit/journal | Ensure tenant + parent + chronological access paths; avoid deleting audit history |
| Statutory catalogues | Confirm effective-date and jurisdiction predicates; enforce non-overlapping effective ranges at application/domain level or DB-supported design |

## Required validation checklist before production

- [ ] Run clean `migrate:fresh` on the actual supported DB engine/version (with seeders separate).
- [ ] Upgrade a copy of each supported deployed schema version.
- [ ] Run duplicate and orphan preflight queries before new constraints.
- [ ] Verify tenant columns are NOT NULL for tenant-owned tables, and NULL only for explicitly global tables.
- [ ] Validate FK key types and signedness.
- [ ] Run tests for duplicate payroll runs/details and cross-tenant references.
- [ ] Capture EXPLAIN plans and index usage for payroll, attendance, HR search, leave, and reporting workloads.
- [ ] Measure index build locking and storage against realistic data volume.
- [ ] Test backup restoration and migration failure recovery.
- [ ] Check migrations in CI against the same database engine as production.

## Audit limitations

This is a static source review, not a live database audit. It does not confirm actual production schema drift, row-level orphan/duplicate counts, index utilization, query latency, table size, or successful migration execution. Those require database access, representative data (anonymized), CI runs, and query plans.
