# Government and Private sectors

OpenHR PH is installed for **one sector**: a Government installation or a Private
installation. The installer records the sector, pins every company to it, and the
application selects the matching policy for payroll, catalogues, screens and
reports.

`Non-Profit` remains a valid value on `companies.type` for legacy data. It follows
the **Private** policy because the Labor Code applies; it is not a third sector.

```text
openhr:install --sector=Government --country=PH
openhr:install --sector=Private --country=PH
openhr:install --sector=Government --force   # change an existing installation
```

## Research: what differs

The table records what the software models. Rates and amounts are **not** kept
in this repository's sector config; they belong in the effective-dated
`statutory_*` tables so a historical payroll stays reproducible.

| Concern | Government | Private | Where it lives |
| --- | --- | --- | --- |
| Social insurance | GSIS, RA 8291. 9% employee / 12% employer are the **initial** rates on AMC up to the AMC limit, with a 2%/12% tier above it and Board authority to adjust. Current GSIS ceiling practice needs confirmation. | SSS, RA 11199: 15% total (10% employer / 5% employee), MSC ₱5,000–₱35,000. The statute's table ends at 2025; a 2026 circular must be checked. | `app/Jurisdictions/Philippines/Config/sector.php` selects the agency; `statutory_gsis` / `statutory_sss_brackets` hold the rates |
| Health / housing | PhilHealth, RA 11223 Sec. 10: 5% for 2024–2025, floor ₱10,000, ceiling ₱100,000. Pag-IBIG rate and cap still need confirmation. | Same statutes. | `statutory_philhealth`, `statutory_pagibig` |
| Withholding tax | RA 10963: ₱90,000 cap on 13th month and other benefits, covering RA 6686 and PD 851 benefits. | Same. | `statutory_tax_brackets`; the cap is `CompensationCatalogue::OTHER_BENEFITS_EXCLUSION` |
| Remittance deadlines | GSIS: first 10 days; late interest at least 2% simple/month (RA 8291 Secs. 6(b), 7). | SSS: employer deducts and remits employee + employer share (RA 11199 Secs. 18–19). Deadline schedule still needs confirmation. | Remittance working papers |
| Mandatory identifiers | GSIS BP, TIN, PhilHealth, Pag-IBIG; plantilla/item number | SSS, TIN, PhilHealth, Pag-IBIG | `statutory.required_identifiers`, employee form |
| Base pay | Salary grade + step (DBM schedule). The 3-year step increment is pending confirmation (likely EO 201 s.2016 / EO 64 s.2024). | Contract/minimum wage | `salary_grades`, `employees.salary_grade/step` |
| Government allowances | Uniform/clothing up to ₱7,000/yr (GAA, e.g. RA 11975 Sec. 58; DBM BC 2024-1). Medical allowance exists (BC 2024-6; amount pending). PERA/RATA/hazard/subsistence/laundry need confirmation. | Not applicable | `app/Jurisdictions/Philippines/Config/sector.php` compensation elements; `compensations` catalogue |
| Bonuses | Mid-year bonus: one month basic as of May 15 (EO 201 s.2016, DBM BC 2017-2). Year-end bonus + cash gift (DBM BC 2016-4; ₱5,000 confirmed only in the BC footnote). SRI (AO 40 s.2025 / BC 2025-3). CNA incentive (BC 2024-4, 2025-2, 2026-1; amount pending). PBB and loyalty cash gift pending. | 13th month, PD 851 Sec. 1, due by December 24. | `bonus.items`; `CompensationCatalogue` |
| Leave | Maternity 105 days (RA 11210); paternity 7 days (RA 8187, both sectors); solo parent up to 7 days (RA 11861, both sectors). CSC VL/SL/SPL/forced leave and monetization pending confirmation; VAWC 10 days pending confirmation. | SIL 5 days after 1 year (Labor Code Art. 95), with the small-establishment and paid-leave exceptions. Same maternity/paternity/solo parent laws. | `leave.types`; `leave_types` table |
| Working time | Labor Code Title I excludes government employees (Art. 82). Government OT/ND/holiday rules pending confirmation. | OT +25% (Art. 87); night differential +10% for 10 p.m.–6 a.m. (Art. 86); holiday pay pending. | `rules.night_differential`; payroll engine |
| Retirement / exit | GSIS pension formula (RA 8291 Secs. 9–13): 37.5% of revalued AMC + 2.5%/year beyond 15, cap 90%; separation/unemployment benefits defined. Terminal leave rules pending. | RA 7641: at least ½ month salary per year of service; a 6-month fraction counts as one year. | `rules.exit`; terminal leave command |
| HR records | PDS (CS Form 212), SALN (RA 6713), service record, plantilla, NOSA, appointment, CSC eligibility — exact form rules pending. | 201 file, contract, BIR 2316, clearances — exact rules pending. | `documents`; `payroll:documents` |
| Remittances / audit | GSIS, PhilHealth, Pag-IBIG, BIR, COA register — COA layout pending. | SSS R-3, PhilHealth, Pag-IBIG, BIR, DOLE reports — exact forms pending. | `reports`; `payroll:remittance` |
| Employment types | Permanent, Temporary, Casual, Contractual, Job Order, Contract of Service | Regular, Probationary, Project, Seasonal, Fixed-term, Part-time | `employment_types` catalogue |

### Verification status

Items marked "pending" above were not confirmed against the primary text during
the initial research. Do **not** turn them into active seeds until an owner reads
the issuance and records it in `statutory_sources`. The following sources have
already been checked:

- [RA 8291](https://lawphil.net/statutes/repacts/ra1997/ra_8291_1997.html)
- [RA 11199](https://lawphil.net/statutes/repacts/ra2019/ra_11199_2019.html)
- [RA 11223](https://lawphil.net/statutes/repacts/ra2019/ra_11223_2019.html)
- [PD 442 (Labor Code)](https://lawphil.net/statutes/presdecs/pd1974/pd_442_1974.html)
- [PD 851](https://lawphil.net/statutes/presdecs/pd1975/pd_851_1975.html)
- [RA 7641](https://lawphil.net/statutes/repacts/ra1992/ra_7641_1992.html)
- [RA 6686](https://lawphil.net/statutes/repacts/ra1988/ra_6686_1988.html)
- [RA 10963](https://lawphil.net/statutes/repacts/ra2017/ra_10963_2017.html)
- [RA 11210](https://lawphil.net/statutes/repacts/ra2019/ra_11210_2019.html)
- [RA 8187](https://lawphil.net/statutes/repacts/ra1996/ra_8187_1996.html)
- [RA 11861](https://lawphil.net/statutes/repacts/ra2022/ra_11861_2022.html)
- [DBM BC 2017-2 (mid-year bonus)](https://www.dbm.gov.ph/wp-content/uploads/Issuances/2017/Budget%20Circular/BUDGET%20CIRCULAR%20NO.%202017-2.pdf)
- [DBM BC 2016-4 (year-end bonus and cash gift)](https://www.dbm.gov.ph/wp-content/uploads/Issuances/2016/Budget%20Circular/BUDGET%20CIRCULAR%20NO.%202016%20-%204.pdf)
- [DBM BC 2025-3 (SRI)](https://www.dbm.gov.ph/wp-content/uploads/Issuances/2025/Budget-Circular/BUDGET-CIRCULAR-NO-2025-3.pdf)
- [DBM BC 2024-1 (uniform/clothing)](https://www.dbm.gov.ph/wp-content/uploads/Issuances/2024/Budget-Circular/BUDGET-CIRCULAR-NO-2024-1-DATED-APRIL-4-2024.pdf)
- [DBM budget circular index](https://www.dbm.gov.ph/index.php/budget-circulars)

Still open: CSC Omnibus Rules on Leave (MC 41 s.1998), CSC/DBM overtime and night
differential rules, Pag-IBIG Circular 460, PERA via DBM NBC 599, step increment
(EO 201/EO 64), loyalty award, PBB guidelines, RA 9262 Sec. 43, RA 1616/RA 660
retirement, BIR forms, CS Form 212, SALN, and COA payroll audit rules.

## Architecture

```text
app/Enums/Sector.php                          Government | Private
app/Sectors/SectorManager.php                 current / for / forCompany
app/Sectors/Contracts/SectorPolicy.php        the contract consumers depend on
app/Sectors/Contracts/SectorFeaturePack.php   screens, commands, reports a sector adds
app/Sectors/Contracts/SectorReadiness.php     extra readiness checks
app/Sectors/Contracts/RemittanceForm.php      one remittance working paper
app/Sectors/Contracts/DocumentTemplate.php    one printable HR document
app/Sectors/ConfigurableSector.php            config-backed implementation
app/Sectors/GovernmentSector.php              public-sector policy
app/Sectors/PrivateSector.php                 private-sector policy
app/Sectors/Support/{SectorProfile,FeatureSet,NullFeaturePack}.php
app/Sectors/Catalogues/…                      employment, leave, document, sector seeders
app/Jurisdictions/<Country>/Config/sector.php country-specific sector differences
config/sectors.php                            installation default only
```

Public-sector code lives in one place: `app/Jurisdictions/Philippines/Government/`.

```text
app/Jurisdictions/Philippines/Government/
├── GovernmentFeaturePack.php      implements SectorFeaturePack
├── Models/                        PDS, NOSA, plantilla, salary grade, service record
├── Admin/Resources/               PlantillaItem, SalaryGrade, Nosa, ServiceRecord, LeaveCard
├── Admin/menu.php                 the Government menu section
├── Console/Commands/              plantilla, salary-grade, step, loyalty, terminal leave
├── Database/Seeders/              salary-grade and plantilla reference data
└── Support/ Reports/ Documents/   readiness, employee fields, GSIS/COA, templates
```

`app/Jurisdictions/Philippines/Statutory` is country law for **both** sectors
(SSS, PhilHealth, Pag-IBIG, BIR) plus the GSIS calculator. The social-insurance
choice is a strategy under `Statutory/Schemes`:

```text
Schemes/SocialInsuranceScheme.php   code, label, identifier field, compute()
Schemes/SssScheme.php               private sector (RA 11199)
Schemes/GsisScheme.php              public sector (RA 8291)
Schemes/SchemeResolver.php          agency code -> scheme
```

`SectorManager` resolves in this order:

1. `installation_settings.sector` (written by `openhr:install`);
2. the legacy `IS_GOVERNMENT` environment flag;
3. `config('sectors.default')` (Private).

Payroll resolves **per company** so legacy rows keep working. The installer pins
every company to the installation sector, so the two normally agree.

```php
use App\Sectors\SectorManager;

$policy = app(SectorManager::class)->current();

$policy->sector();                          // Sector::Government
$policy->socialInsuranceAgency();           // gsis
$policy->leaveConversionTaxableDays();      // null = fully exempt
$policy->featurePack()->adminResources();   // government screens
$policy->featurePack()->remittanceForms();  // gsis and coa working papers
```

Core code never tests the sector. It asks the policy, the feature pack, or the
social-insurance scheme. The only compatibility shims left are the deprecated
`is_government` JSON field and `Installation::isGovernment()`, both kept for
older parity fixtures and templates.

Sector-tagged resources and menu items are hidden from the other sector:

```php
// app/Jurisdictions/Philippines/Government/Admin/Resources/PlantillaItem.php
public static ?string $sector = 'Government';
public static ?string $jurisdiction = 'PH';
```

```php
// app/Jurisdictions/Philippines/Government/Admin/menu.php
['label' => 'Government', 'sector' => 'Government', 'jurisdiction' => 'PH', …]
```

The government menu is merged by `Navigation` from the active feature pack, so a
Private installation never sees the section even though the classes are loaded.

### Payroll and the Go engine

`App\Services\Payroll\Computation\Config` carries `sector`,
`social_insurance` (`sss` or `gsis`) and `leave_conversion_taxable_days`.
`is_government` remains in the JSON contract so older parity fixtures keep
working; new code reads the scheme. The Go engine mirrors this with
`Config.SocialInsurance` and `Config.LeaveConversionTaxableDays`.

The PHP calculators live under `App\Jurisdictions\Philippines\Statutory`. That
namespace is **Philippine statutory law**, not public-sector policy. Do not put
Government-only HR rules there.

### One schema

Government tables (`plantilla_items`, `salary_grades`, `nosas`,
`service_records`, `leave_cards`, `employees_plantilla`) stay in the shared
schema. They are created for every installation and only seeded or surfaced when
the sector is Government. This keeps `openhr:install --force`, historical payroll
and rollback simple. `openhr:sector:audit` reports foreign-sector rows,
`openhr:sector:prune --apply` deactivates foreign catalogue rows, and
`openhr:sector:repair --apply` re-pins company types.

The CS Form 212 tables (`pds_*`), the leave ledger (`leave_card`, `manual_log`,
`compensatory_timeoffs`) and `leave_applications.approved_by` follow the same
rule. These are the tables the legacy stores and the `kawayanmedia/pds` and
`kawayanmedia/leave-forms` services read and write, so they are created for
every installation and stay empty on a Private one.

### The Kawayan Media packages

The three document packages are framework-agnostic, so the application binds
their storage seams to the shared tables in `AppServiceProvider::register()`:

| Interface | Implementation | Tables |
| --- | --- | --- |
| `LeaveForms\Contract\LeaveStoreInterface` | `Government\Legacy\LegacyLeaveStore` | `leave_applications`, `leave_card`, `compensatory_timeoffs`, `manual_log`, `timesheets` |
| `DtrPdf\Contract\DtrStoreInterface` | `Government\Legacy\TimesheetDtrStore` | `timesheets`, `leave_card` |
| `Pds\Contract\PdsStoreInterface` | `Government\Legacy\EloquentPdsStore` | `pds_*` |
| `Pds\Contract\PdsRepositoryInterface` | `Government\Legacy\EloquentPdsRepository` | `pds_*`, `employees` |

The write side stays behind `App\Jurisdictions\Philippines\Government\Services\LeaveCardPoster`:

- `postApprovedLeave()` runs from `ApproveLeaveJob` and spends VL, SL or WOP on the card;
- `postUndertimeForMonth()` runs from `ProcessPayrollJob` and writes the month's
  `UT-` row through `DtrRecorder::postUndertime()`;
- `leave-card:undertime` and `leave-card:applications` repair history.

All card writes are tenant-scoped (the stores resolve the company from
`TenantContext`) and no-op unless the company is Government. `DtrReportBuilder`
still uses `NullTardinessStore`, so printing a DTR never rewrites payroll data.

The printed forms are served by `Admin\GovernmentDocumentController` under
`admin/documents/*`; the leave forms are built by
`Government\Services\GovernmentLeaveForms`, and the PDS by
`PdsGenerator` with the repository above.

### Catalogues

`App\Sectors\Catalogues\SectorCatalogue` is the single entry point used by the
installer and the demo seeders:

- employment types;
- leave types (CSC set vs Labor Code set);
- deduction templates;
- loan programmes (GSIS vs SSS/Pag-IBIG);
- the global compensation catalogue, filtered by the `sector` column.

### Global leave type catalogue

Leave types are system-wide, like compensations. `leave_types.company_id` is nullable:

- `NULL` — a shared row every company sees. The optional `sector` column limits a row to `Government` or `Private`; an empty `sector` applies to both.
- a company id — that company's override of the shared row with the same name, or a leave type only that company uses.

`App\Models\Leave` exposes the catalogue as `effective()` (shared rows not shadowed by a company row, plus the company's rows), `forSector()` (shared rows plus the active sector), `system()` and `overrides()`. Admins manage it under **Leave Management → Leave Types**: shared rows are read-only, an **Override** action copies one into the company, and a company can add its own types. An override can change the allowance, deductibility, deduct-from and active flag; the name, code and legal basis stay with the shared row.

`LeaveTypeCatalogue::sync()` seeds the default catalogue, or the defaults plus one sector when `openhr:install` has locked a sector. The migration merges the legacy per-company copies into shared rows and repoints `leave_requests` and `timesheets` at the surviving row.

`DocumentCatalogue` is read-only: it returns the checklist for
`payroll:documents`. Uploaded-document storage is not part of this layer.

## Commands

| Command | Sector | Purpose |
| --- | --- | --- |
| `plantilla:generate` | Government | Create plantilla items from employee records |
| `salary_grade:generate` | Government | Copy a salary schedule to the next year |
| `payroll:step-increments` | Government | Report or apply the next salary step |
| `payroll:loyalty-awards` | Government | Report or create the loyalty cash gift assignment |
| `payroll:terminal-leave` | Government | Compute terminal leave for separated employees |
| `payroll:documents` | both | Print the sector document/identifier checklist |
| `payroll:remittance --format=sector` | both | Write the sector's remittance set |
| `payroll:remittance --format=coa` | Government | COA-style payroll register working paper |
| `openhr:sector:audit` | both | Report rows that do not match the installation sector |
| `openhr:sector:prune` | both | Deactivate foreign-sector catalogue rows |
| `openhr:sector:repair` | both | Re-pin every company to the installation sector |

All write-capable commands are dry runs unless `--apply` is passed. Government
commands extend `App\Console\Commands\SectorCommand` and refuse to run when the
installation sector does not match.

## Adding a sector

1. Add a case to `App\Enums\Sector` with `socialInsuranceAgency()`.
2. Add a profile to the jurisdiction's `Config/sector.php` with the same keys as
   the others and return it from `Jurisdiction::sectorProfile()`.
3. Add a class extending `ConfigurableSector` and return it from
   `SectorManager::make()`.
4. Add a `SectorFeaturePack` for the sector's screens, menu, commands,
   readiness, remittance forms, employee fields and journal accounts; return its
   class from `Jurisdiction::sectorFeaturePack()`.
5. Add the sector to the resource/menu tags and to the tests in
   `tests/Unit/SectorTest.php`, `tests/Feature/Admin/SectorCatalogueTest.php` and
   `tests/Feature/Admin/SectorBoundaryTest.php`.

The profile-completeness test fails when the new profile omits a key, which keeps
the profiles structurally aligned. `SectorBoundaryTest` fails when sector
branching leaks outside `app/Sectors` and the Government module.
