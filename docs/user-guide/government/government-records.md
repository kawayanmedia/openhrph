---
description: "Government employee records in OpenHR PH: salary grades, NOSA, service records, leave cards, PDS/201 file and official record corrections."
---

# Government records

This page covers the reference and official-record screens in the **Government** menu: Salary Grades,
NOSA, Service Records, and Leave Cards. The PDS/201 file is covered in
[Reports and payslips](../shared/reports-and-payslips.md).

## Salary grades

**Government → Salary Grades**

Salary grades are the reference table used by plantilla items and appointments. Keep the grade and step
values aligned with the authorized salary schedule. Do not edit a historical grade to change past
appointments; update the schedule for future effectivity.

## NOSA

**Government → NOSA**

Record Notice of Salary Adjustment (NOSA) entries:

- employee and position,
- salary grade and step,
- effectivity date,
- reference and approving authority,
- supporting document.

NOSA records support payroll changes and the employee's service record. Keep the effectivity date accurate;
payroll uses it to decide when the new salary applies.

## Service records

**Government → Service Records**

The service record is the employee's official service history. It includes appointments, status changes,
and other recorded movements.

1. Review the service record after each validated appointment or completed personnel action.
2. Correct errors through the appropriate government process, using effective dates and supporting
   documents.
3. Do not delete history. If a record is wrong, add a correcting entry or update the source appointment and
   let the record regenerate.

Service records are used by retirement eligibility, GSIS claims, and terminal-leave review.

## Leave cards

**Government → Leave Cards** holds one card header per employee (name, code, account number).
**Government → Leave Card Entries** is the official CSC ledger underneath it.

The ledger is written for you; you do not type the entries:

- **Approved leave** posts a VL or SL row with the days the approval marked on the timesheet. Leave
  without pay posts to the absence-without-pay column and is labelled `(WOP)`.
- **Payroll** posts one undertime row per employee and month (`UT-days-hours-minutes`), built from the
  late and undertime minutes on the timesheets. The row is dated on the last day of the month.
- **Leave credits** are posted with **Post Leave Earnings** (1.25 days a month, or 0.625 per
  semi-monthly cut-off).

An undertime row is charged to credits only when the `tardy_autodeduct` setting is `yes`; otherwise it
is recorded but inactive. The row removes itself when the month's minutes return to zero.

Leave cards record government leave balances and entries. They support:

- leave application review,
- terminal-leave computation at retirement,
- audits of leave credits and usage.

Check the leave card before approving terminal leave. The retirement calculation records the reviewed
days and daily rate; it does not replace the official leave card.

Two repair commands rebuild the ledger without touching payroll:

```bash
php artisan leave-card:undertime 2026 3 --company=1           # report what would be written
php artisan leave-card:undertime 2026 3 --company=1 --apply   # write it
php artisan leave-card:applications 2026-01-01 2026-06-30 --apply
```

`leave-card:applications` backfills approved applications that were imported from the old system and
never reached the card.

### Printable forms

The employee 201 file (`Employees → employee → 201 file`) has the Government toolbar:

- **PDS (CS Form 212)** — the four-page Personal Data Sheet,
- **Service record** — the CSC service record from the service record entries,
- **Leave certification** — the certificate of leave credits,
- **Statement of leave** — the year-by-year statement with the forwarded balance and money value.

An approved or pending leave request also has **Print CS Form 6** on its actions.

## PDS and 201 file

The employee's PDS and 201 file are generated from the employee record and the government records above.
Open them from the employee record or **Reports → Employee Master File**. See
[Reports and payslips](../shared/reports-and-payslips.md#201-file).

## Privacy and retention

Service records, leave cards, NOSA entries, and PDS data are sensitive. Limit access to HR staff who need
them. Retain records according to your agency's records-retention schedule; do not delete official records
to correct a mistake.

## Common problems

| Problem | What to check |
| --- | --- |
| Salary grade is missing from a plantilla item | The salary grade reference must exist and be effective. |
| NOSA is not reflected in payroll | Check the effectivity date and whether payroll has been reopened/reprocessed. |
| Service record is missing an appointment | The appointment must be validated and the personnel action completed. |
| Leave card balance differs from the portal | Confirm the leave card entries and the leave ledger; the leave card is the official government record. |
| 201 file is missing government data | Check the employee record, appointment, service record, and leave card. |

## Related documentation

- [Government-sector HR](government-hr.md)
- [Appointments](government-appointments.md)
- [Personnel actions](government-personnel-actions.md)
- [Government separation and retirement](government-separation-retirement.md)
- [Reports and payslips](../shared/reports-and-payslips.md)
