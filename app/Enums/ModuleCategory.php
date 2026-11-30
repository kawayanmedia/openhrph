<?php

namespace App\Enums;

/**
 * A grouping of optional HR modules used by the setup wizard and Features page.
 */
enum ModuleCategory: string
{
    case People = 'people';

    case Talent = 'talent';

    case Operations = 'operations';

    case Compliance = 'compliance';

    public function label(): string
    {
        return match ($this) {
            self::People => 'People',
            self::Talent => 'Talent',
            self::Operations => 'Operations',
            self::Compliance => 'Compliance',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::People => 'Employment lifecycle, separation and retirement.',
            self::Talent => 'Hiring, performance and learning.',
            self::Operations => 'Attendance corrections and timesheet approvals.',
            self::Compliance => 'Statutory sources, rules and rule versions.',
        };
    }
}
