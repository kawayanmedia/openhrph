# Payroll concurrency and state-transition strategy

**Scope:** One payroll record and its processing, review, approval, and reopen lifecycle.

## State machine

```text
open / draft / failed / processed
              |
              v
            queued
              |
              v
            running
              |
              v
           processed
              |
              v
           approved
              |
       owner + reason
              |
              v
           processed
```

- Only `open`, `draft`, `failed`, or `processed` can be submitted for processing.
- `queued` and `running` reject another process request.
- A processed payroll can be approved only after the review/segregation checks pass.
- Approved and closed payrolls can only be reopened by the company owner with a non-empty reason.
- Reopening is a correction workflow, not a direct status edit: reverse the posted journal, unlock the covered timesheets, reopen the payroll period, and record payroll/HR audit events in the same database transaction.

## Concurrency controls

### 1. Request-side row lock

The Livewire process, review, approve, and reopen actions lock the payroll row with `lockForUpdate()` inside a transaction. The current state is re-read under that lock. A request cannot validate a stale status and then overwrite a newer transition.

### 2. Atomic worker claim

The request changes an eligible payroll to `queued`. Each worker then executes a conditional update equivalent to:

```sql
UPDATE payrolls
SET status = 'running'
WHERE id = ? AND company_id = ? AND status = 'queued';
```

Exactly one competing worker can change the row. A duplicate delivery or retry updates zero rows and exits without invoking the engine.

### 3. Writer-side lock and guard

The PHP and Go writers acquire a row lock inside their payroll-output transaction and require the persisted status to be `running`. The Go engine additionally retains its MySQL advisory lock. After the first writer commits the run as `processed`, another writer sees that state and is refused before changing details, revisions, YTD ledgers, or audit events.

### 4. Serialized approval and reopening

Approval and reopening both lock and re-read the same payroll row. The state update, payroll audit, period lock/unlock, timesheet lock/unlock, and journal post/reversal execute in one transaction. Only the transition that still matches the locked current state may commit.

### 5. Late job callbacks

Job completion and failure writes are conditional on the expected status. A late failure callback cannot turn an approved payroll into failed; a late completion callback cannot overwrite an approval or a reopen.

## Audit expectations

| Transition | Required audit evidence |
| --- | --- |
| Queue processing | Processing queued event; attendance/premium overrides when applicable |
| Processed | Engine version, input hash, totals, revision and processing audit |
| Review | Reviewer, timestamp, optional note |
| Approval | Approver, timestamp, segregation override reason when applicable, journal posting |
| Reopen | Owner, timestamp, mandatory reason, journal reversal, timesheet unlock, payroll and HR audit |

## Regression coverage

- Feature test rejects a second process request while the first request is queued.
- Feature test invokes two worker deliveries and verifies only one invokes the engine.
- Existing feature tests cover approval only from processed state, reopen reason, and owner authorization.
- MySQL integration test verifies a second writer cannot add another revision or audit event after the first writer commits.
- PHP and Go writers both use row-level locking and the same running-state guard.

## Operational notes

- The queue worker must be running for payrolls above the inline threshold.
- A payroll that remains queued needs queue-worker and failed-job investigation; do not manually change its status without reconciling the queue.
- A payroll stuck in running requires investigation of the worker, engine process, and database transaction before retrying.
- The special-pay and annual-adjustment console commands claim newly created runs as `running` with a conditional update before invoking the engine; they finalize/fail only while the run remains in the expected state.\n- Do not use direct SQL or the engine CLI to reopen approved/closed payrolls. Use the owner-controlled admin workflow so the journal and timesheet reversals cannot be skipped.
- These controls are transaction and state-transition safeguards, not a substitute for MySQL backup/recovery, reconciliation, or payroll release approval.
