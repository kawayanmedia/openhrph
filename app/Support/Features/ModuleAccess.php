<?php

namespace App\Support\Features;

use App\Enums\HrModule;
use App\Models\User;
use App\Support\Tenancy\TenantContext;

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
    /**
     * @var array<string, bool>
     */
    private array $decisions = [];

    /**
     * @var array<string, array<string, bool>|null>
     */
    private array $groups = [];

    public function __construct(
        private readonly ModuleFlags $flags,
        private readonly TenantContext $tenant,
    ) {}

    /**
     * Installation-wide module switches are an owner or platform-admin decision.
     */
    public function canManage(?User $user): bool
    {
        return $user !== null
            && ($user->owner || $user->ownsAnyCompany() || $user->isPlatformAdmin());
    }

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

        $key = $user->getKey().':'.($this->tenant->id() ?? $user->company_id).':'.$module->value;

        return $this->decisions[$key] ??= $this->resolve($user, $module);
    }

    private function resolve(User $user, HrModule $module): bool
    {
        $cacheKey = $user->getKey().':'.($this->tenant->id() ?? $user->company_id);

        $access = $this->groups[$cacheKey] ??= $user->groupForTenant()?->module_access;

        if (! is_array($access) || $access === []) {
            return true;
        }

        if (in_array($module->value, $access, true)) {
            return true;
        }

        return ! empty($access[$module->value]);
    }
}
