# OpenHR PH Enterprise Roadmap

**Objective:** Prepare OpenHR PH for a controlled Philippine private-sector pilot, starting around 100–500 employees and validating against a 500–1,000 employee test profile.

**Principle:** Prove isolation, payroll correctness, security, and operational readiness before expanding feature breadth. Keep the open-source core and enable independent implementation partners.

## Phase 0 — Baseline
- [ ] Review audit and assign owners to findings.
- [ ] Choose pilot scope, deployment model, and boundaries.
- [ ] Create P0/P1/P2 backlog and readiness board.
- [ ] Establish repeatable synthetic tenant fixtures and non-production environment.
- [ ] Capture current CI, test, and deployment status.
**Exit:** Approved scope, measurable acceptance criteria, and prioritized backlog.

## Phase 1 — Payroll correctness and tenant isolation (P0)
- [ ] Integration-test Go payroll database loader with deterministic seeded fixtures.
- [ ] Test transaction rollback using injected failures.
- [ ] Test concurrent process/approve/reopen attempts; enforce valid state transitions at database level.
- [ ] Expand cross-tenant authorization tests across admin, portal, API, exports, media, reports, cache, search, queues, and payroll.
- [ ] Test tenant context cleanup on long-lived workers and failed jobs.
- [ ] Add invariants for revisions, locking, approvals, reopen reason, audit trail, YTD ledger, and journal reversals.
- [ ] Run PHP/Go parity and independent expected-value corpus in CI.
- [ ] Create payroll release gate with authoritative sources and effectivity review.
**Exit:** Repeatable CI evidence; no unresolved critical/high defects.

## Phase 2 — Security and recoverability (P0)
- [ ] Conduct focused security assessment and remediate findings.
- [ ] Verify MFA/SSO support and document gaps.
- [ ] Verify least privilege and privileged access review.
- [ ] Verify secrets/dependency scanning and secure release process.
- [ ] Set backup encryption, retention, RPO/RTO, and restoration runbook.
- [ ] Execute restore drill and document outcome.
- [ ] Review sensitive-data logging, uploads, API keys, rate limits, and session controls.
**Exit:** Security-review evidence, restore evidence, incident ownership and escalation.

## Phase 3 — Performance and observability (P1)
- [ ] Build synthetic 500/1,000 employee profiles with realistic departments, shifts, attendance, leave, and payroll groups.
- [ ] Benchmark payroll, imports, ESS concurrency, dashboards, and reports.
- [ ] Define initial SLOs for latency, payroll duration, queue backlog, and errors.
- [ ] Verify centralized structured logs, metrics, tracing/error reporting, and actionable alerts.
- [ ] Validate worker sizing, cache/Redis, and indexes using measured results.
- [ ] Publish scaling guidance and known capacity limits.
**Exit:** Reproducible benchmark report and approved capacity baseline.

## Phase 4 — Enterprise onboarding and operations (P1)
- [ ] Define employee import templates and validation report.
- [ ] Verify dry-run, duplicate detection, reconciliation, rollback, and audit.
- [ ] Document migration of employee master, attendance, leave balances, compensation, payroll history, and YTD.
- [ ] Create implementation runbook and customer UAT/acceptance checklist.
- [ ] Document topology, upgrade/rollback, maintenance, monitoring, support escalation, data export/deletion, retention, and tenant exit.
- [ ] Document API versioning, idempotency, rate limits, and integration support.
- [ ] Prepare privacy/DPA and security responsibility materials with qualified review.
**Exit:** Repeatable onboarding process with delivery artifacts.

## Phase 5 — Design-partner pilot (P1)
- [ ] Select private-sector partner with executive and HR/payroll owners.
- [ ] Agree scope, success measures, data responsibilities, and rollback/exit.
- [ ] Configure organization, payroll groups, shifts, leave, approvals, and roles.
- [ ] Migrate and reconcile employee data and balances.
- [ ] Parallel-run payroll for at least two cycles against incumbent process.
- [ ] Resolve differences and obtain customer sign-off.
- [ ] Go live only after P0 evidence and acceptance.
- [ ] Conduct post-go-live review; share sanitized case study only with permission.
**Exit:** Successful reconciled pilot and documented learnings.

## Phase 6 — Enterprise packaging and partner ecosystem (P2)
- [ ] Define enterprise deployment profile without fragmenting the open-source core.
- [ ] Package hosting, implementation, migration, support, and SLA services.
- [ ] Publish partner implementation and contribution standards.
- [ ] Evaluate stronger isolation options for special customer needs.
- [ ] Expand capacity targets and customer segment based on evidence.
**Exit:** Repeatable delivery model and clear service boundaries.

## Suggested labels
- enterprise
- priority:P0 / priority:P1 / priority:P2
- security, payroll, tenancy, performance, operations, documentation, pilot

## Guardrails
- Do not claim enterprise-grade security, compliance certification, or capacity based only on documentation.
- Do not introduce microservices without measured bottlenecks; retain the modular monolith initially.
- Require regression tests for tenant-isolation or payroll-control changes.
- Keep customer data and production payroll out of fixtures, logs, and public issues.
