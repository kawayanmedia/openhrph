<?php

namespace App\Livewire\Admin\Support;

use App\Enums\HrModule;
use App\Models\AdminNavPin;
use App\Sectors\SectorManager;
use App\Support\Features\ModuleAccess;
use App\Support\Installation\Installation;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class Navigation
{
    /**
     * While true, company-level hiding is ignored so the company settings
     * screen can list entries that are currently hidden.
     */
    private static bool $ignoreCompanyHidden = false;

    /**
     * The filtered menu sections ready for rendering.
     */
    public static function sections(): Collection
    {
        return collect(config('admin.menu', []))
            ->merge(Installation::jurisdiction()->adminMenu())
            ->merge(Installation::sectorPolicy()->featurePack()->adminMenu())
            ->map(fn (array $section) => static::normalizeSection($section))
            ->filter()
            ->values();
    }

    protected static function normalizeSection(array $section): ?array
    {
        if (static::hidden($section)) {
            return null;
        }

        if (! static::canSee($section['can'] ?? null, $section['sector'] ?? $section['sectors'] ?? null, $section['jurisdiction'] ?? null)) {
            return null;
        }

        if (! static::moduleAllows($section['module'] ?? null)) {
            return null;
        }

        $path = trim(config('admin.path'), '/');

        if (($section['type'] ?? null) === 'dashboard') {
            return [
                'key' => $section['key'] ?? null,
                'label' => $section['label'] ?? 'Dashboard',
                'icon' => $section['icon'] ?? null,
                'url' => "/{$path}/dashboard",
                'items' => collect(),
                'groups' => collect(),
                'trailing' => collect(),
            ];
        }

        if (($section['type'] ?? null) === 'link') {
            return [
                'key' => $section['key'] ?? null,
                'label' => $section['label'] ?? '',
                'icon' => $section['icon'] ?? null,
                'url' => "/{$path}{$section['url']}",
                'items' => collect(),
                'groups' => collect(),
                'trailing' => collect(),
            ];
        }

        $items = collect($section['items'] ?? [])
            ->map(fn (array $item) => static::normalizeItem($item))
            ->filter()
            ->values();

        $groups = collect($section['groups'] ?? [])
            ->map(function (array $group) {
                if (static::hidden($group)) {
                    return null;
                }

                if (! static::canSee($group['can'] ?? null, $group['sector'] ?? $group['sectors'] ?? null, $group['jurisdiction'] ?? null)) {
                    return null;
                }

                if (! static::moduleAllows($group['module'] ?? null)) {
                    return null;
                }

                $group['items'] = collect($group['items'] ?? [])
                    ->map(fn (array $item) => static::normalizeItem($item))
                    ->filter()
                    ->values();

                return $group['items']->isEmpty() ? null : $group;
            })
            ->filter()
            ->values();

        $trailing = collect($section['trailing'] ?? [])
            ->map(fn (array $item) => static::normalizeItem($item))
            ->filter()
            ->values();

        // A section whose items are all hidden by a module, sector, permission
        // or company preference should not leave an empty heading behind.
        $hadContent = ! empty($section['items']) || ! empty($section['groups']) || ! empty($section['trailing']);

        if ($hadContent && $items->isEmpty() && $groups->isEmpty() && $trailing->isEmpty()) {
            return null;
        }

        return [
            'key' => $section['key'] ?? null,
            'label' => $section['label'] ?? '',
            'icon' => $section['icon'] ?? null,
            'url' => $section['url'] ?? null,
            'items' => $items,
            'groups' => $groups,
            'trailing' => $trailing,
        ];
    }

    protected static function normalizeItem(array $item): ?array
    {
        if (static::hidden($item)) {
            return null;
        }

        if (! static::canSee($item['can'] ?? null, $item['sector'] ?? $item['sectors'] ?? null, $item['jurisdiction'] ?? null)) {
            return null;
        }

        if (! static::moduleAllows($item['module'] ?? null)) {
            return null;
        }

        $path = trim(config('admin.path'), '/');

        $url = match ($item['type'] ?? null) {
            'dashboard' => "/{$path}/dashboard",
            'resource' => "/{$path}/resources/{$item['key']}",
            'link' => "/{$path}{$item['url']}",
            default => $item['url'] ?? '#',
        };

        $resourceClass = ($item['type'] ?? null) === 'resource'
            ? ResourceRegistry::find((string) ($item['key'] ?? ''))
            : null;

        $resourceModule = $resourceClass === null ? null : $resourceClass::$module;

        if ($resourceModule !== null && ! static::moduleAllows($resourceModule->value)) {
            return null;
        }

        $label = $item['label'] ?? null;

        if ($label === null && ($item['type'] ?? null) === 'resource') {
            $label = $resourceClass
                ? $resourceClass::pluralLabel()
                : Str::title(Str::replace('-', ' ', (string) ($item['key'] ?? '')));
        }

        return [
            'key' => $item['key'] ?? null,
            'label' => $label,
            'url' => $url,
            'icon' => $item['icon'] ?? null,
        ];
    }

    /**
     * Menu keys that map to the coarse group permissions on user groups.
     */
    protected const PERMISSION_MAP = [
        'companies' => 'Company Settings',
        'general_settings' => 'Company Settings',
        'offices' => 'Offices',
        'employees' => 'Employees',
        'users' => 'Users',
        'departments' => 'Departments',
        'devices' => 'Devices',
        'holidays' => 'Holidays',
    ];

    /**
     * @param  string|array<int, string>|null  $sector
     */
    protected static function canSee(?string $key, string|array|null $sector = null, string|array|null $jurisdiction = null): bool
    {
        if (! static::sectorAllows($sector)) {
            return false;
        }

        if (! static::jurisdictionAllows($jurisdiction)) {
            return false;
        }

        if ($key === null) {
            return true;
        }

        if (in_array($key, config('admin.hidden_menu', []), true)) {
            return false;
        }

        $user = Auth::user();

        if (! $user || $user->owner || config('admin.allow_all', false)) {
            return true;
        }

        if ($key === 'companies' && $user->ownsAnyCompany()) {
            return true;
        }

        $permission = static::PERMISSION_MAP[$key] ?? null;

        if ($permission === null) {
            return true;
        }

        return ! empty($user->groupForTenant()?->permissions[$permission]);
    }

    /**
     * A menu section, group or item tagged with a module is hidden when the
     * installation has switched that module off.
     */
    protected static function moduleAllows(?string $module): bool
    {
        if ($module === null || $module === '') {
            return true;
        }

        $resolved = HrModule::tryFrom($module);

        return $resolved === null || app(ModuleAccess::class)->allows(Auth::user(), $resolved);
    }

    /**
     * @param  string|array<int, string>|null  $jurisdiction
     */
    protected static function jurisdictionAllows(string|array|null $jurisdiction): bool
    {
        if ($jurisdiction === null) {
            return true;
        }

        $current = Installation::jurisdiction()->code();
        $allowed = array_map('strval', (array) $jurisdiction);

        foreach ($allowed as $candidate) {
            if (strcasecmp($candidate, $current) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  string|array<int, string>|null  $sector
     */
    protected static function sectorAllows(string|array|null $sector): bool
    {
        if ($sector === null) {
            return true;
        }

        $current = app(SectorManager::class)->currentSector();
        $allowed = array_map('strval', (array) $sector);

        foreach ($allowed as $candidate) {
            if (strcasecmp($candidate, $current->value) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the signed-in user passes a menu permission key.
     */
    public static function allowsPermission(?string $permission): bool
    {
        return static::canSee($permission);
    }

    /**
     * A stable key for a section, group or menu item.
     *
     * Resource items use their resource key, links use their path and other
     * nodes fall back to a slug of their label.
     */
    public static function itemKey(array $node): string
    {
        if (! empty($node['key'])) {
            return (string) $node['key'];
        }

        if (! empty($node['url'])) {
            return static::normalizeKey((string) $node['url']);
        }

        return Str::slug((string) ($node['label'] ?? ''));
    }

    /**
     * Strip the admin path so raw and normalized links share one key.
     */
    protected static function normalizeKey(string $key): string
    {
        $key = trim($key, '/');
        $path = trim((string) config('admin.path'), '/');

        if ($path !== '' && str_starts_with($key, $path.'/')) {
            return substr($key, strlen($path) + 1);
        }

        return $key;
    }

    /**
     * Whether the installation or the active company has hidden a node.
     */
    protected static function hidden(array $node): bool
    {
        $candidates = array_values(array_unique(array_filter([
            $node['key'] ?? null,
            $node['can'] ?? null,
            isset($node['url']) ? static::normalizeKey((string) $node['url']) : null,
            Str::slug((string) ($node['label'] ?? '')),
        ])));

        $hidden = array_merge(
            (array) config('admin.hidden_menu', []),
            static::$ignoreCompanyHidden ? [] : static::companyHidden(),
        );

        return array_intersect($candidates, array_map('strval', $hidden)) !== [];
    }

    /**
     * @return array<int, string>
     */
    protected static function companyHidden(): array
    {
        $company = app(TenantContext::class)->company();

        $hidden = $company?->hidden_menu;

        if (! is_array($hidden)) {
            return [];
        }

        // The company form stores a BooleanGroup map (key => true); older
        // rows and API callers may store a plain list of keys.
        return array_is_list($hidden)
            ? array_values(array_filter(array_map('strval', $hidden)))
            : array_values(array_map('strval', array_keys(array_filter($hidden))));
    }

    /**
     * Every visible menu item keyed by its stable key.
     *
     * @return array<string, array{key: string, label: string, url: string, section: string|null}>
     */
    public static function flatten(): array
    {
        $items = [];

        foreach (static::sections() as $section) {
            if (($section['url'] ?? null) !== null) {
                $key = static::itemKey($section);

                $items[$key] = [
                    'key' => $key,
                    'label' => (string) $section['label'],
                    'url' => (string) $section['url'],
                    'section' => null,
                ];
            }

            $collect = function (array $item, string $sectionLabel) use (&$items): void {
                $key = static::itemKey($item);

                $items[$key] = [
                    'key' => $key,
                    'label' => (string) ($item['label'] ?? ''),
                    'url' => (string) ($item['url'] ?? ''),
                    'section' => $sectionLabel,
                ];
            };

            foreach ($section['items'] as $item) {
                $collect($item, (string) $section['label']);
            }

            foreach ($section['groups'] as $group) {
                foreach ($group['items'] as $item) {
                    $collect($item, (string) $section['label'].' · '.$group['label']);
                }
            }

            foreach ($section['trailing'] as $item) {
                $collect($item, (string) $section['label']);
            }
        }

        return $items;
    }

    /**
     * The menu keys a company can hide, keyed by their stable key.
     *
     * @return array<string, string>
     */
    public static function hideableItems(): array
    {
        static::$ignoreCompanyHidden = true;

        try {
            $options = [];

            // Whole sections can be hidden too; their key is the label slug.
            foreach (static::sections() as $section) {
                if (($section['url'] ?? null) === null && ($section['label'] ?? '') !== '') {
                    $options[Str::slug((string) $section['label'])] = $section['label'].' (whole section)';
                }
            }

            return $options + collect(static::flatten())
                ->map(fn (array $item): string => trim(($item['section'] ? $item['section'].' · ' : '').$item['label']))
                ->all();
        } finally {
            static::$ignoreCompanyHidden = false;
        }
    }

    /**
     * Whether a URL is reachable from the signed-in user's filtered menu.
     */
    public static function allowsUrl(string $url): bool
    {
        return collect(static::flatten())->contains(
            fn (array $item): bool => $item['url'] === $url,
        );
    }

    /**
     * The signed-in user's pinned menu items, resolved against the live menu.
     *
     * Pins whose module, permission or company visibility changed drop out.
     *
     * @return Collection<int, array{key: string, label: string, url: string, section: string|null}>
     */
    public static function pins(): Collection
    {
        $user = Auth::user();
        $companyId = app(TenantContext::class)->id();

        if ($user === null || $companyId === null) {
            return collect();
        }

        $keys = AdminNavPin::query()
            ->where('company_id', $companyId)
            ->where('user_id', $user->getKey())
            ->orderBy('sort_order')
            ->pluck('item_key');

        if ($keys->isEmpty()) {
            return collect();
        }

        $items = static::flatten();

        return $keys
            ->map(fn (string $key): ?array => $items[$key] ?? null)
            ->filter()
            ->values();
    }
}
