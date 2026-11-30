<?php

namespace App\Support\Features;

use App\Enums\HrModule;
use App\Models\User;

/**
 * Decides whether a signed-in user may use a module.
 *
 * The installation switch is the outer gate. A group can then narrow that to
 * the modules its team actually works in. A group without an explicit list
 * keeps every module the installation has enabled, so existing groups are
 * unchanged.
 */
final class ModuleAccess
{
    public function __construct(private readonly ModuleFlags $flags) {}

    public function allows(?User $user, HrModule $module): bool
    {
        if ($this->flags->disabled($module)) {
            return false;
        }

        if ($user === null) {
            return true;
        }

        if ($user->owner || $user->isPlatformAdmin() || config('admin.allow_all', false)) {
            return true;
        }

        $access = $user->groupForTenant()?->module_access;

        if (! is_array($access) || $access === []) {
            return true;
        }

        if (in_array($module->value, $access, true)) {
            return true;
        }

        return ! empty($access[$module->value]);
    }
}
