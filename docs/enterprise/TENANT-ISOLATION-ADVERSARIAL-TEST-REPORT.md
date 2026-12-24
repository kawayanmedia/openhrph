# Tenant-isolation adversarial test report

Issue: [#37](https://github.com/kawayanmedia/openhrph/issues/37)

## Objective

Use synthetic tenant Alpha and tenant Beta records to demonstrate that requests and jobs executing in Alpha's context cannot read or mutate Beta's HR/payroll data. This report separates executable regression evidence from source-review notes and remaining validation work.

## Isolation controls reviewed

- `TenantContext::run()` `finally` restoration of nested context.
- `TenantScope` fail-closed query behavior when no tenant is resolved, and company constraint when a tenant is active.
- `BelongsToTenant` model create/update hooks for explicit foreign-company writes and tenant reassignment.
- HTTP `ResolveTenant` middleware cleanup in a `finally` block.
- Queue tenant payload and terminal-event handling in `RestoreQueueTenant`.
- `CompanySwitcher` membership authorization (existing feature tests).
- Existing admin resource list/detail isolation checks.

## Executable coverage matrix

| Surface / threat | Test evidence in repository | Status |
| --- | --- | --- |
| Admin resource list excludes foreign tenant rows | `TenantIsolationTest` | Covered |
| Admin resource detail for foreign tenant is not found | `TenantIsolationTest` | Covered |
| Scoped model query does not return a foreign record | `AdversarialTenantIsolationTest` | Covered |
| Explicit foreign tenant create is rejected | `AdversarialTenantIsolationTest` | Covered |
| Existing tenant-owned record cannot be moved to another tenant | `AdversarialTenantIsolationTest` | Covered |
| `TenantContext::run()` restores nested context after success and thrown exception | `AdversarialTenantIsolationTest` | Covered |
| HTTP tenant context is cleared when downstream request throws | `AdversarialTenantIsolationTest` | Covered |
| Queue context clears after processed, exception, and failed terminal events | `AdversarialTenantIsolationTest` | Covered |
| Company switching validates membership | `TenantSwitcherTest` | Covered |
| Tenant-aware settings cache isolation | `SettingsCacheIsolationTest` | Covered |
| Queue payload carries tenant; processed event clears/restores context | `QueueTenantTest` | Covered |
| Employee portal document download cannot resolve another tenant's document | `PortalTenantBoundaryTest` | Covered |
| Employee portal certificate download cannot resolve another tenant's request | `PortalTenantBoundaryTest` | Covered |
| Employee certificate request listing excludes another employee's requests within the same tenant | `PortalTenantBoundaryTest` | Covered |
| Separation case transition and clearance-task completion reject foreign-tenant records when called at service layer | `SeparationServiceTest` | Covered |
| Attendance ingestion API authenticated with Alpha company key cannot match a Beta employee punch | `AttendanceApiTenantIsolationTest` | Covered |
| Workflow delegation cannot authorize a task using another tenant's delegation record; same-tenant delegation remains valid | `WorkflowDelegationTenantIsolationTest` plus resolver tenant filters | Covered |
| Multi-company user cannot act on workflow task outside active tenant even when directly assigned; pending task list filters by active company | `WorkflowDelegationTenantIsolationTest` plus `WorkflowEngine` tenant gates | Covered |
| Workflow organizational-unit resolution and membership checks constrain unit and employee queries by tenant | `ApproverResolver` source guard | Implemented; targeted adversarial tests remain |
| Employee portal record reads/writes, endpoint-by-endpoint | No exhaustive synthetic cross-tenant suite identified in this pass | Follow-up validation |
| Attendance ingest by company key: foreign employee match is denied | `AttendanceApiTenantIsolationTest` | Covered for this path |
| Remaining API/integration endpoints, including device-key flows, Contis, and all endpoints | No endpoint-wide adversarial matrix evidenced here | Follow-up validation |
| Exports, reports, media/document retrieval, search, cache variants | Existing features are broad; exhaustive endpoint-by-endpoint adversarial proof not established in this pass | Follow-up validation |
| Payroll actions and generated artifacts across tenant boundary | Payroll feature and model scopes exist; comprehensive adversarial coverage across every payroll endpoint/artifact not established in this pass | Follow-up validation |
| Position assignment service rejects a foreign employee passed directly from another tenant | `PositionAssignmentTest` plus service-level company gate | Covered |
| Employment service rejects starting an employment record for a foreign-tenant employee; subsequent employment operations company-bound | `EmploymentServiceTenantIsolationTest` plus service tenant checks | Covered for start; further operations need broader adversarial tests |
| Other HR service actions with deliberately unscoped model re-fetches (appointment, personnel action) | Initial source review indicates callers generally pass scoped model instances; service-level tenant guards are not comprehensively proven | Follow-up validation |
| Static inventory of all reachable `withoutTenant()` / unscoped query usages | Source search is not a complete call-graph authorization audit | Follow-up validation |

## Findings and residual risk

1. **Tenant context lifecycle has explicit regression coverage.** The new tests exercise nested context restoration on both normal and exceptional paths, HTTP middleware cleanup when downstream code throws, and queue cleanup across success/exception/failure events.
2. **Model-level isolation guards are covered using synthetic Alpha/Beta fixtures.** Scoped reads are constrained; explicit foreign-company creation and tenant reassignment are rejected.
3. **Company switching is membership-gated.** Existing `TenantSwitcherTest` covers authorized switching, rejection for non-members, and owner/member creation permissions.
4. **Workflow tasks were also vulnerable to cross-tenant visibility/action when a user belonged to multiple companies.** `WorkflowEngine` task listing, task/instance locking, and `ApproverResolver::canAct()` now constrain the active tenant; tenant membership is validated for actionability. An adversarial regression case checks the direct-assignee scenario for a multi-company user.
5. **Employment service methods now enforce active tenant boundaries.** Employment start validates employee/company and actor membership before the unscoped row lock; employment records are re-fetched with company predicates for contract, probation, regularization, and termination operations. A foreign-employee start regression case is added.
6. **Position assignment/reporting service methods now enforce active tenant boundaries.** The direct `assign()` entry point validates employee-company alignment and actor membership before performing unscoped row locking, and the key re-fetches for assignment mutations are explicitly company constrained. A synthetic foreign-employee service invocation is rejected.
7. **Workflow task visibility and action paths were vulnerable to cross-tenant task access for a multi-company account.** The engine now scopes pending-task listing, delegation candidate lookup, task/instance row locking, cancel/resubmit retrieval, and resolver action checks to the active tenant. A synthetic Alpha/Beta test verifies only Alpha's task is listed and a Beta task cannot be approved in Alpha context.
8. **Workflow delegation and unit authorization had an unscoped-query risk.** `ApproverResolver` used `withoutTenant()` for delegation records and organizational units/employee unit membership. The resolver now requires a tenant context and explicitly constrains these lookups to its company; an adversarial test demonstrates that a foreign-company delegation no longer authorizes the action, while a same-company delegation still does.
9. **Government appointment and personnel-action service methods exposed direct-call tenant risks.** Both services now validate active tenant and actor membership before state changes; foreign employee creation and foreign record transition calls are covered by synthetic regression tests. Personnel-action linked plantilla and current appointment retrievals are company constrained.
10. **The BIR 2316 YTD export used a raw join with employee id only.** The join now also requires `employees.company_id = employee_payroll_ytd.company_id`, so inconsistent/corrupted employee associations cannot cross the tenant boundary in the exported dataset.
9. **The current evidence is not a blanket endpoint authorization attestation.** The acceptance criterion requiring adversarial proofs for every portal, API, export/report, media, search, cache, and payroll surface remains broader than the tests added in this pass.
12. **Residual risk: deliberate unscoping.** `withoutTenant()` and raw query-builder operations bypass Eloquent tenant scopes by design. Each reachable use must be reviewed for authorization and explicit company predicates; a search result alone does not prove a safe call graph.

## Validation commands

Run in a checkout with the project's PHP dependencies and configured test database:

```bash
php artisan test tests/Feature/Tenancy
php artisan tenancy:audit
```

The tenancy audit command is useful for model/table trait and orphaned-row checks, but it does not replace route-level adversarial tests or review of unscoped query usages. This report does not claim those commands were run by the remote repository-editing session.

## Completion gate

Issue #37 should only be marked complete after the CI suite passes and the remaining endpoint-specific validation either:
- is added as executable synthetic cross-tenant tests, or
- is documented as a scoped exception with the authorization boundary and residual risk explicitly accepted.
