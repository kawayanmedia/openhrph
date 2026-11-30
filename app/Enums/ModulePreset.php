<?php

namespace App\Enums;

/**
 * Named bundles of optional HR modules offered during installation.
 *
 * Core is the baseline feature set (employees, organisation, attendance,
 * leave, payroll and reports) and therefore enables no optional module.
 */
enum ModulePreset: string
{
    case Core = 'core';

    case Essentials = 'essentials';

    case Talent = 'talent';

    case Compliance = 'compliance';

    case Full = 'full';

    /**
     * @return array<int, HrModule>
     */
    public function modules(): array
    {
        return match ($this) {
            self::Core => [],
            self::Essentials => [HrModule::Employment, HrModule::Workforce],
            self::Talent => [
                HrModule::Recruitment,
                HrModule::Employment,
                HrModule::Separation,
                HrModule::Performance,
                HrModule::Learning,
            ],
            self::Compliance => [HrModule::Compliance, HrModule::Employment, HrModule::Retirement],
            self::Full => HrModule::cases(),
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Core => 'Core',
            self::Essentials => 'HR essentials',
            self::Talent => 'Talent',
            self::Compliance => 'Compliance and retirement',
            self::Full => 'Full suite',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Core => 'Employee records, organisation structure, attendance, leave, payroll and reports.',
            self::Essentials => 'Core plus employments, contracts, onboarding and timesheet approvals.',
            self::Talent => 'Core plus recruitment, onboarding, performance and learning.',
            self::Compliance => 'Core plus compliance rules and retirement cases.',
            self::Full => 'Every HR module, including recruitment, performance, learning, retirement and compliance.',
        };
    }

    public function recommendedFor(?string $sector): bool
    {
        return $this === self::recommended($sector);
    }

    /**
     * The preset pre-selected in the setup wizard for a sector.
     */
    public static function recommended(?string $sector): self
    {
        return strcasecmp((string) $sector, 'Government') === 0
            ? self::Compliance
            : self::Essentials;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $preset): array => [$preset->value => $preset->label()])
            ->all();
    }

    public static function tryFromKey(string $key): ?self
    {
        $normalized = strtolower(trim($key));

        return self::tryFrom($normalized)
            ?? collect(self::cases())->first(fn (self $preset): bool => strcasecmp($preset->label(), $key) === 0);
    }
}
