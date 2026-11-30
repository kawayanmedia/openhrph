<?php

namespace App\Enums;

/**
 * An HR module that can be switched on or off for the whole installation.
 *
 * Each module is backed by a Laravel Pennant feature flag named
 * `hr.<module>` and resolved through `App\Support\Features\ModuleFlags`.
 * Modules are enabled by default so a fresh deployment behaves as before.
 */
enum HrModule: string
{
    case Recruitment = 'recruitment';

    case Employment = 'employment';

    case Separation = 'separation';

    case Workforce = 'workforce';

    case Performance = 'performance';

    case Learning = 'learning';

    case Retirement = 'retirement';

    case Compliance = 'compliance';

    public const FEATURE_PREFIX = 'hr.';

    /**
     * The Pennant feature name that stores this module's state.
     */
    public function featureName(): string
    {
        return self::FEATURE_PREFIX.$this->value;
    }

    public static function fromFeatureName(string $name): ?self
    {
        if (! str_starts_with($name, self::FEATURE_PREFIX)) {
            return null;
        }

        return self::tryFrom(substr($name, strlen(self::FEATURE_PREFIX)));
    }

    /**
     * The category the setup wizard and Features page group this module under.
     */
    public function category(): ModuleCategory
    {
        return match ($this) {
            self::Recruitment, self::Performance, self::Learning => ModuleCategory::Talent,
            self::Employment, self::Separation, self::Retirement => ModuleCategory::People,
            self::Workforce => ModuleCategory::Operations,
            self::Compliance => ModuleCategory::Compliance,
        };
    }

    /**
     * Modules that must be enabled for this module to work.
     *
     * Enabling a module enables its dependencies; disabling a module with
     * enabled dependents requires a cascade.
     *
     * @return array<int, self>
     */
    public function dependsOn(): array
    {
        return match ($this) {
            self::Separation, self::Retirement => [self::Employment],
            default => [],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Recruitment => 'Recruitment',
            self::Employment => 'Employment',
            self::Separation => 'Separation',
            self::Workforce => 'Workforce',
            self::Performance => 'Performance',
            self::Learning => 'Learning',
            self::Retirement => 'Retirement',
            self::Compliance => 'Compliance',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Recruitment => 'Requisitions, vacancies, applicants, screening, interviews, assessments and job offers.',
            self::Employment => 'Employments, contracts, probation reviews, regularization and onboarding.',
            self::Separation => 'Separation cases, clearance templates and tasks, and final settlements.',
            self::Workforce => 'Attendance corrections and timesheet approvals.',
            self::Performance => 'Performance cycles, goals, reviews, ratings and development plans.',
            self::Learning => 'Training courses, sessions, enrollments and employee certifications.',
            self::Retirement => 'Retirement cases, plans, calculations and external claim tracking.',
            self::Compliance => 'Compliance sources, rules and rule versions.',
        };
    }

    /**
     * The admin menu section that belongs entirely to this module.
     */
    public function menuSection(): string
    {
        return $this->label();
    }

    /**
     * The employee portal route segment guarded by this module, if any.
     */
    public function portalPath(): ?string
    {
        return match ($this) {
            self::Recruitment => 'job-vacancies',
            self::Performance => 'performance',
            self::Learning => 'training',
            default => null,
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $module): array => [$module->value => $module->label()])
            ->all();
    }
}
