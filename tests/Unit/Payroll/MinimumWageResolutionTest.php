<?php

use App\Services\Payroll\Computation\Config;
use App\Services\Payroll\Computation\Employee;
use App\Services\Payroll\Computation\MinimumWage;
use App\Services\Payroll\Engine\Legacy\LegacyInput;
use App\Services\Payroll\Engine\PayrollEngineException;

function minimumWageResolutionConfig(array $wages = []): Config
{
    return new Config(
        minimumWages: $wages,
        defaultRegion: 'NCR',
        defaultIndustry: 'NON-AGRICULTURE',
    );
}

it('resolves a wage order only for the employee region and industry', function (): void {
    $employee = new Employee(
        id: 10,
        number: 'EMP-010',
        region: 'CALABARZON',
        industry: 'NON-AGRICULTURE',
    );

    $wage = new MinimumWage(
        region: 'CALABARZON',
        industry: 'NON-AGRICULTURE',
        wageOrder: 'IVA-23',
        amount: 60_000,
        effectiveFrom: '2026-10-26',
    );

    expect(LegacyInput::resolveMinimumWage(minimumWageResolutionConfig([$wage]), $employee))
        ->toBe(60_000);
});

it('allows an explicitly general wage-order row only within the same region', function (): void {
    $employee = new Employee(
        id: 11,
        region: 'CALABARZON',
        industry: 'AGRICULTURE',
    );

    $wage = new MinimumWage(
        region: 'CALABARZON',
        industry: 'GENERAL',
        wageOrder: 'IVA-23',
        amount: 55_000,
        effectiveFrom: '2026-10-26',
    );

    expect(LegacyInput::resolveMinimumWage(minimumWageResolutionConfig([$wage]), $employee))
        ->toBe(55_000);
});

it('prefers an exact industry row over a later general row', function (): void {
    $employee = new Employee(
        id: 16,
        region: 'CALABARZON',
        industry: 'NON-AGRICULTURE',
    );

    $specific = new MinimumWage(
        region: 'CALABARZON',
        industry: 'NON-AGRICULTURE',
        wageOrder: 'IVA-23',
        amount: 60_000,
        effectiveFrom: '2026-10-26',
    );

    $general = new MinimumWage(
        region: 'CALABARZON',
        industry: 'GENERAL',
        wageOrder: 'IVA-24',
        amount: 65_000,
        effectiveFrom: '2026-11-01',
    );

    expect(LegacyInput::resolveMinimumWage(
        minimumWageResolutionConfig([$specific, $general]),
        $employee,
    ))->toBe(60_000);
});

it('rejects conflicting applicable rates instead of selecting the higher amount', function (): void {
    $employee = new Employee(
        id: 17,
        region: 'CALABARZON',
        industry: 'NON-AGRICULTURE',
    );

    $first = new MinimumWage(
        region: 'CALABARZON',
        industry: 'NON-AGRICULTURE',
        wageOrder: 'IVA-23',
        amount: 60_000,
        effectiveFrom: '2026-10-26',
    );

    $second = new MinimumWage(
        region: 'CALABARZON',
        industry: 'NON-AGRICULTURE',
        wageOrder: 'IVA-24',
        amount: 65_000,
        effectiveFrom: '2026-10-26',
    );

    expect(fn () => LegacyInput::resolveMinimumWage(
        minimumWageResolutionConfig([$first, $second]),
        $employee,
    ))->toThrow(PayrollEngineException::class, 'multiple conflicting minimum-wage rates');
});

it('rejects a missing employee region instead of using the configured default', function (): void {
    $employee = new Employee(id: 12, industry: 'NON-AGRICULTURE');

    expect(fn () => LegacyInput::resolveMinimumWage(
        minimumWageResolutionConfig(),
        $employee,
    ))->toThrow(PayrollEngineException::class, 'has no region');
});

it('rejects a missing employee industry instead of using the configured default', function (): void {
    $employee = new Employee(id: 13, region: 'CALABARZON');

    expect(fn () => LegacyInput::resolveMinimumWage(
        minimumWageResolutionConfig(),
        $employee,
    ))->toThrow(PayrollEngineException::class, 'has no industry');
});

it('rejects another region or industry as a fallback', function (): void {
    $employee = new Employee(
        id: 14,
        region: 'CALABARZON',
        industry: 'AGRICULTURE',
    );

    $wage = new MinimumWage(
        region: 'NCR',
        industry: 'NON-AGRICULTURE',
        wageOrder: 'NCR-28',
        amount: 75_500,
        effectiveFrom: '2026-09-26',
    );

    expect(fn () => LegacyInput::resolveMinimumWage(
        minimumWageResolutionConfig([$wage]),
        $employee,
    ))->toThrow(PayrollEngineException::class, 'no effective minimum-wage order');
});

it('rejects statutory wage rows without an order identifier or effectivity date', function (): void {
    $employee = new Employee(
        id: 15,
        region: 'CALABARZON',
        industry: 'NON-AGRICULTURE',
    );

    $wage = new MinimumWage(
        region: 'CALABARZON',
        industry: 'NON-AGRICULTURE',
        amount: 60_000,
    );

    expect(fn () => LegacyInput::resolveMinimumWage(
        minimumWageResolutionConfig([$wage]),
        $employee,
    ))->toThrow(PayrollEngineException::class, 'no effective minimum-wage order');
});
