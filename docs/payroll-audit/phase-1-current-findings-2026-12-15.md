# Phase 1 — Payroll Accuracy and Philippine Statutory Compliance

**Review date:** 15 December 2026  
**Repository reviewed:** `kawayanmedia/openhrph`, `main`  
**Review type:** Source-code and public-primary-source review. This is not a CPA opinion, legal opinion, production-database audit, or certification of payroll compliance.

## Executive summary

The November 2026 payroll audit is partly stale. The current source tree contains implementation and tests for several issues it previously described as open:

- Monthly-paid and daily-paid computation paths exist in the Go engine and PHP fallback.
- Additional earnings and deductions are represented in the payroll model and computation path.
- Night overtime is included in the overtime bucket and its night differential is calculated separately.
- Tests exist for night overtime, monthly-paid fixed period basic, MWE exemption coverage, and final-pay 13th-month proration.

Those code changes are encouraging, but they do not prove the production database has complete, current statutory data or that all rules are correctly applied in live payrolls.

The highest-priority issue identified in this pass is **fail-open minimum-wage resolution**: the Go loader assigns NCR / non-agriculture defaults, and the resolver uses those defaults when an employee's region or industry is blank. The data-quality command can report missing region/industry, but the inspected payroll loader does not itself reject that employee before calculating the MWE exemption. A wrong wage-order match can therefore affect MWE tax exemption and below-minimum-wage checks.

A second item requiring professional interpretation is the **meal allowance de minimis cap**. RR 29-2025 describes a daily meal allowance for overtime/night work capped at 30% of the basic minimum wage on a per-region basis. The current engine models a percentage of the hourly minimum wage for each overtime hour. These are not obviously equivalent. Do not silently change this calculation without a CPA/tax practitioner confirming the intended application.

## Findings

### P1-01 — Minimum-wage resolver falls back to NCR / non-agriculture when employee data is missing

**Severity:** High  
**Status:** Needs code remediation and production-data verification

**Evidence in current source:**

- `payroll-engine/internal/db/load.go` sets `cfg.DefaultRegion = "NCR"` and `cfg.DefaultIndustry = "NON-AGRICULTURE"`.
- `resolveMinimumWage()` substitutes those defaults when `employee.Region` or `employee.Industry` is blank.
- `loadEmployees()` reads employee region/industry, falling back to the office.
- `app/Console/Commands/PayrollDataQuality.php` reports missing region/industry and invalid MWE flags, but this is a separate diagnostic command; the inspected Go payroll load path does not call it as a blocking validation.

**Risk:** An employee with incomplete location/industry data can be assessed using a default wage order that does not apply to their worksite or sector. This can distort minimum-wage checks and the MWE tax exemption.

**Recommended remediation:**

1. Resolve region and industry from the employee, then office, and require a valid wage-order match for the payroll date.
2. Do not use NCR / non-agriculture as a silent fallback for a missing employee value.
3. If an employee is marked MWE and the applicable wage order cannot be resolved, stop the run with an actionable validation error.
4. Add Go unit tests for missing region, missing industry, unknown region, unknown industry, and a valid exact match.
5. Add a Laravel feature test proving that a payroll run cannot process an MWE employee with unresolved wage-order data.

**Acceptance criteria:** No MWE exemption is calculated from an implicit default region or industry. A missing or ambiguous wage-order match is visible and blocks reliance on the run.

### P1-02 — 2026 regional wage orders require a complete effective-dated import

**Severity:** High  
**Status:** Data coverage must be verified; not proven by source inspection alone

The NWPC's current official pages show wage orders taking effect during 2026. Examples include:

- CALABARZON Wage Order IVA-23, effective 26 October 2026; the increase varies by municipality classification and sector.
- NCR Wage Order NCR-28, effective 26 September 2026, with daily rates of ₱718–₱755.
- Additional 2026 orders and later tranche dates are listed in the NWPC's current wage-order matrix.

The repository's minimum-wage loader supports effective-dated regional/industry rows, but this review did not query the connected production database or prove that every applicable 2026 wage order is imported correctly.

**Recommended remediation:**

1. Import the current NWPC matrix into `statutory_min_wage` with region, industry/category, wage-order identifier, exact locality coverage where needed, amount, effective-from and effective-to dates, and source URL.
2. Ensure the schema can distinguish locality/municipality classes where the wage order has different rates within one region.
3. Add date-boundary tests for each imported wage order and tests that reject missing coverage.
4. Add a readiness report that lists employees with no applicable wage order.

**Acceptance criteria:** For each employee, the engine resolves exactly one applicable minimum-wage rate for their locality, sector and payroll date; historical payrolls continue to resolve the historical rate.

### P1-03 — RR 29-2025 meal-allowance ceiling interpretation needs professional confirmation

**Severity:** Medium / potentially high tax impact  
**Status:** Professional interpretation required; do not change engine arithmetic yet

BIR RR 29-2025 states that a daily meal allowance for overtime work and night/graveyard shifts is non-taxable up to 30% of the basic minimum wage on a per-region basis. It also updates other de minimis ceilings, including rice subsidy ₱2,500/month, clothing ₱8,000/year, medical cash allowance to dependents ₱2,000/semester, medical assistance ₱12,000/year, laundry ₱400/month, achievement awards ₱12,000/year and gifts ₱6,000/year.

The current Go model defines `DeMinimisHourlyOT`; `deMinimisHourlyOTCeiling()` calculates 30% of an hourly minimum-wage rate for each overtime hour. The current defaults for the other listed ceilings match the values shown in RR 29-2025.

**Question for CPA/tax review:** Does the 30% cap apply per overtime/night-shift workday against the daily minimum wage, or is an hourly pro-ration legally appropriate for this product's allowance model? The wording in the regulation is daily and per-region; the current engine comment describes an hourly cap.

**Recommended remediation:** Obtain written interpretation, document the calculation basis, then align Go, PHP, imports, payslip descriptions and tests. Add scenarios for a full qualifying workday, partial overtime, night-shift work, multiple qualifying days and regional minimum-wage differences.

### P1-04 — Statutory rate verification is not the same as statutory correctness

**Severity:** High  
**Status:** Ongoing compliance control

The repository has effective-dated statutory tables and a `payroll:statutory:verify` command. That is a good control foundation. However, a row covering the payroll date and a source-status field do not, by themselves, prove that the row's amount and legal interpretation are correct.

Sources checked for this pass:

- SSS currently publishes the 15% contribution schedule effective 1 January 2025, with 5% employee / 10% employer, MSC up to ₱35,000, and EC paid by the employer at ₱10 or ₱30 according to MSC.
- Pag-IBIG's official circular index lists Circular 460, the maximum fund salary increase effective 1 February 2024; this pass did not establish a superseding 2026 MFS schedule.
- BIR RR 29-2025 updates de minimis ceilings and should be reflected in the effective-dated import for 2026 payrolls.
- PhilHealth's 2026 contribution basis and any applicable issuance were not conclusively verified in this source pass. Do not infer a new or unchanged rate solely from an existing database row.

**Recommended remediation:**

1. Require each statutory source record to identify the exact issuance, publication date, effectivity, source URL, reviewer and confirmation date.
2. Distinguish `verified`, `provisional` and `superseded` schedules.
3. Make strict verification a required release gate for payroll dates where a schedule is provisional or unconfirmed.
4. Have a Philippine CPA/payroll specialist sign off on SSS, PhilHealth, Pag-IBIG, BIR and de minimis schedules before production reliance.

## Existing code and test coverage observed

The following current files/tests were present during this source review:

- `payroll-engine/internal/payroll/compute.go` — regular payroll, premiums, statutory deductions, MWE exemption and taxable-income computation.
- `payroll-engine/internal/db/load.go` — company-scoped employee loading, attendance loading, statutory schedule loading and minimum-wage resolution.
- `payroll-engine/internal/payroll/compliance_test.go` — includes `TestNightOvertimePaysTheOvertimeBaseAndTheDifferential` and `TestMonthlyPaidStaffReceiveAFixedPeriodBasic`.
- `payroll-engine/internal/payroll/audit_coverage_test.go` — includes MWE exemption and final-pay 13th-month scenarios.
- `app/Services/Payroll/Computation/Computer.php` — PHP fallback computation.
- `app/Services/Payroll/Computation/Rules.php` — PHP day-type and premium rules.
- `app/Console/Commands/PayrollDataQuality.php` — reports missing employee wage-order data and invalid MWE flags.
- `app/Console/Commands/PayrollStatutoryVerify.php` — checks statutory table coverage and source status.

**Verification limitation:** This review read repository source and public official sources. It did not execute Go/PHP test suites, run the payroll engine against a production database, inspect live statutory table contents, or recalculate actual employee payslips.

## Official sources

1. NWPC, CALABARZON Wage Order IVA-23 announcement (effective 26 October 2026): https://nwpc.dole.gov.ph/calabarzon-private-sector-workers-to-receive-wage-hike-on-october-26/
2. NWPC, current regional minimum wage rates and wage-order matrix: https://nwpc.dole.gov.ph/
3. NWPC, NCR current minimum wage rates under Wage Order NCR-28: https://nwpc.dole.gov.ph/ncr/
4. BIR Revenue Regulations No. 29-2025, de minimis benefits: https://bir-cdn.bir.gov.ph/BIR/pdf/RR%20No.%2029-2025%20digest%20FINAL.pdf
5. SSS, official contribution schedule: https://www.sss.gov.ph/pay-contribution/
6. Pag-IBIG Fund, official member-services circular index (includes Circular 460): https://www.pagibigfund.gov.ph/about_publication_circulars_memberservices.html

## Recommended next implementation order

1. Fix P1-01 by making minimum-wage resolution fail closed for missing employee region/industry or missing effective-dated wage-order coverage.
2. Add/verify the 2026 wage-order data, including CALABARZON locality and sector differences.
3. Obtain professional confirmation of P1-03 before changing meal-allowance tax treatment.
4. Verify and sign off all statutory imports for the payroll dates that OpenHR PH will support.
5. Run Go/PHP parity tests and seeded Laravel feature tests after each calculation change.
