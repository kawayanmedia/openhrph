# OpenHR PH Enterprise Readiness Audit

**Review date:** 2026-12-24  
**Scope:** Documentation-informed review of the repository's architecture, tenancy, payroll, tests, security, and operations.  
**Target:** Initial private-sector pilot, approximately 100–500 employees, validated against a 500–1,000 employee test profile.  
**Review type:** Not a penetration test, load test, payroll certification, or full source-code audit.

## Executive summary

OpenHR PH documents a strong starting foundation for enterprise HRIS: Laravel 13 / PHP 8.5, modular Livewire administration, company tenancy, tenant-scoped records, Philippine statutory payroll, Go payroll engine with PHP fallback, configurable modules and approvals, audit history, employee self-service, and multi-cloud deployment guides.

**Recommendation: pursue a controlled mid-market pilot, but do not yet claim enterprise-production readiness.** Prioritize proving payroll correctness, tenant isolation, security, recoverability, and measured performance over adding more feature breadth.

## Documented strengths

- Broad HR modules: core HR, recruitment/employment, attendance, leave, payroll, ESS, learning/performance, retirement, compliance, and analytics.
- Modular application and company-level module visibility.
- PHP 8.5+ / Laravel 13, Livewire, optional Filament, MySQL 8, queues, Redis option, Reverb, and Go payroll computation.
- Shared-table tenancy with company_id scoping; fail-closed tenant scope when no tenant context; tenant context cleared in finally blocks.
- Queue payloads carry tenant context and restore/clear it during job lifecycle.
- Payroll revisions, audit events, YTD ledger, journal entries, effective-dated statutory schedules, review/approval/locking, Go engine transaction, dry-run/reopen reason, and PHP/Go parity corpus are described.
- Deployment guides for Docker, AWS, GCP, Azure, Laravel Cloud/Vapor, and desktop.
- Granular permissions, security disclosure, and an open-source release checklist are documented.

## Risks and verification gaps

These are gaps in evidence, not claims that controls are absent.

### P0 — Pilot blockers
1. **Payroll concurrency and rollback:** MySQL loader and rollback coverage was added in PR #41. The current implementation adds queued-worker claiming, row-locked PHP/Go writers, serialized approval/reopen transactions, and concurrent MySQL claim tests. Treat the controls as implemented only after the PR's CI checks pass and the changes are merged.
2. **Tenant isolation assurance:** Expand cross-tenant tests across admin, ESS, API, exports, media/files, reports, queues, cache, search, and payroll. Ensure unsafe unscoped access is not reachable by tenant users.
3. **Backup and recovery:** Define RPO/RTO, encrypted retention, restoration procedure, and conduct a restore drill. Operations documentation is not proof of recoverability.
4. **Payroll release validation:** Establish effective-dated source verification, independent expected-value fixtures, PHP/Go parity, regression tests, approval/locking/reopen invariants, and reviewer sign-off.
5. **Security assessment:** Review auth/MFA, sessions, authorization boundaries, secrets, dependencies, upload handling, rate limiting, API keys, and sensitive-data logging. Verify historic credential/PII remediation from the release checklist.

### P1 — Enterprise pilot prerequisites
6. **Load baseline:** Benchmark representative 500 and 1,000 employee datasets, concurrent ESS usage, imports, reports, and payroll runs; set latency, throughput, and resource targets.
7. **Observability/incident response:** Centralize logs, metrics, error reporting, queue health and payroll job state; define alerts, severity, escalation, response ownership, and customer communications.
8. **Access governance:** Verify least-privilege role templates, department/manager visibility, privileged-user controls, access reviews, offboarding, and document SSO/MFA capabilities/gaps.
9. **Migration/onboarding:** Define import templates, validation/reconciliation, dry-run, rollback, and employee, attendance, leave-balance, and payroll-history migration.
10. **Customer operations:** Publish supported versions, deployment topology, maintenance windows, upgrade/rollback, SLA/support boundaries, retention/export/deletion, and tenant exit procedures.
11. **API governance:** Document versioning, auth, authorization, rate limits, idempotency, auditability, error contract, and integration lifecycle.
12. **Privacy/contract readiness:** Prepare DPA, privacy/security responsibilities, subprocessors, retention policy, incident notification terms, and Philippine Data Privacy Act review with qualified counsel/DPO.

### P2 — Scale and commercial maturity
13. Evaluate tenant-specific database/schema isolation for customers requiring stronger isolation; retain shared-table tenancy only where risk acceptance supports it.
14. Define enterprise packaging, support/SLA tiers, implementation methodology, upgrade policy, and partner delivery standards.
15. Create customer acceptance/UAT packs, payroll parallel-run process, implementation runbooks, and reference architecture diagrams.

## Readiness snapshot

| Capability | Documentation signal | Assessment |
|---|---|---|
| HR feature breadth | Broad modules documented | Strong foundation; validate with pilot users |
| Multi-company tenancy | Detailed model and middleware | Promising; needs broader adversarial tests |
| Payroll | Go engine, PHP fallback, parity and statutory services | Promising; concurrency/database tests explicitly remain |
| Security | Permissions and release checklist | Requires independent verification |
| Reliability/operations | Multi-cloud guides and ops runbook | Needs SLOs and completed restore/incident drills |
| Performance | Queues and infrastructure options | Unknown until benchmarked |
| Enterprise onboarding | User guides/import docs | Needs reconciliation and acceptance process |
| Support/contracts | Not established in this repository review | Separate business/legal workstream |

## Recommended pilot profile

- Private-sector design partner, roughly 100–500 employees.
- One company, Philippine jurisdiction, defined payroll groups and shift patterns.
- Sandbox first; parallel-run at least two payroll cycles against the current system.
- Reconcile employee data, opening balances/YTD, statutory schedules, attendance, payslips, remittance working papers, and approvals; obtain customer sign-off.
- Production cutover only after P0 evidence and an approved rollback plan.

## Limitations

This review uses README and selected repository documentation/design descriptions. It does not inspect every source file or migration, execute tests, load-test infrastructure, validate every statutory rule against current issuances, inspect production configuration, or provide legal/security certification. Readiness claims must be verified against implementation and operational evidence.
