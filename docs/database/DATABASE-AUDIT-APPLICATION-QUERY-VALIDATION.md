# Database Audit — Application Query Findings

**Date:** 2026-12-25  
**Repository:** `kawayanmedia/openhrph`  
**Related report:** [DATABASE-AUDIT-2026-12.md](DATABASE-AUDIT-2026-12.md)

This supplement connects migration/index observations with application query patterns discovered during code search and model review.

## P1 — Payroll detail get-or-create is not database-serialized

**Evidence:**
- `app/Console/Commands/ProcessPayroll.php` uses `PayrollDetail::firstOrNew()` with `company_id, payroll_id, employee_id`.
- `app/Services/Attendance/Attendance.php` also uses `PayrollDetail::firstOrNew()` with those three keys.
- The base migration provides only a non-unique index on `company_id, payroll_id, employee_id`.
- `PayrollDetail` uses Eloquent `SoftDeletes`.

**Impact:** Concurrent payroll-processing paths can both observe no row and create duplicates; the current index accelerates lookup but does not enforce one row per employee/run.

**Remediation design:** First run duplicate checks including active and soft-deleted rows. Confirm whether a soft-deleted detail should be restored/reused or whether a replacement row is valid. Then choose an engine-compatible active-row uniqueness design. A plain unique index over the three fields may conflict with soft-delete semantics, so do not apply it blindly. Serialize creation within the payroll transaction as defense-in-depth and test race conditions.

## P2 — Employee search uses wildcard predicates

**Evidence:** `app/Ai/Tools/FindEmployees.php` searches last_name, employee_number and concatenated last/first name with `LIKE`.

**Impact:** If search strings are leading-wildcard patterns, ordinary B-tree indexes may not help. Concatenated expression matching also will not generally use a conventional index.

**Remediation design:** Validate query shape and search intent. Use prefix matching for employee_number where possible; consider a normalized full-name/search column or full-text index only if the database engine and language/UX requirements fit. Preserve tenant scoping and authorization in the query. Benchmark with representative company sizes.

## P2 — Attendance index matches key workload dimensions, but scope consistency needs validation

**Evidence:** `timesheets` has `(company_id, employee_id, log_date)`, and newer attendance punch/snapshot tables carry their own composite indexes. Application jobs use employee/date criteria to find or create timesheets.

**Impact:** The index is a good basis for company + employee + date access. However, not every job/query path is necessarily tenant-scoped consistently, and the audit cannot establish actual plan usage from schema alone.

**Remediation design:** Review queries that find-or-create daily timesheets for the tenant guard, and capture EXPLAIN plans for employee/date range access and period-wide company/date reports. Add indexes based on verified predicates/order-by, not guessed workload.

## Index tuning guardrails

- Avoid a unique key over soft-delete rows until active/deleted record behavior is settled.
- Existing `(company_id, payroll_id, employee_id)` index is valuable for matching payroll detail get-or-create lookup; uniqueness is a separate integrity question.
- Index selectivity and query plans should be validated with production-like row counts.
- Tenant predicate must be present in data access logic even if the relevant columns are indexed.

## Validation required

The above are static source findings. The database must be available to run duplicate checks, inspect index metadata, and benchmark query plans before implementing a unique constraint or changing index definitions.
