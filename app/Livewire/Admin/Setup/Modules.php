<?php

namespace App\Livewire\Admin\Setup;

use App\Enums\HrModule;
use App\Enums\ModulePreset;
use App\Services\Hr\AuditLogger;
use App\Support\Features\ModuleAccess;
use App\Support\Features\ModuleCatalogue;
use App\Support\Features\ModuleFlags;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * First-run (and later) module selection.
 *
 * The installation switches modules on or off; this page only writes those
 * switches. Companies can still hide individual menu entries afterwards.
 */
#[Layout('layouts.admin')]
class Modules extends Component
{
    public string $preset = 'core';

    /**
     * @var array<string, bool>
     */
    public array $modules = [];

    public bool $configured = false;

    public function mount(ModuleFlags $flags): void
    {
        abort_unless(Auth::user()?->can(config('admin.gate')), 403);

        $this->configured = $flags->configured();

        foreach (HrModule::cases() as $module) {
            $this->modules[$module->value] = $flags->enabled($module);
        }

        $this->preset = $this->matchingPreset() ?? 'custom';
    }

    public function applyPreset(string $preset): void
    {
        $this->ensureCanManage();

        $resolved = ModulePreset::tryFrom($preset);

        if ($resolved === null) {
            return;
        }

        $enabled = array_map(fn (HrModule $module): string => $module->value, $resolved->modules());

        foreach (HrModule::cases() as $module) {
            $this->modules[$module->value] = in_array($module->value, $enabled, true);
        }

        $this->preset = $resolved->value;
    }

    public function toggleModule(string $module, ModuleCatalogue $catalogue, ModuleFlags $flags): void
    {
        $this->ensureCanManage();

        $resolved = HrModule::tryFrom($module);

        if ($resolved === null || $flags->locked($resolved)) {
            return;
        }

        $enabled = ! ($this->modules[$module] ?? false);

        if ($enabled) {
            foreach ([$resolved, ...$catalogue->transitiveDependencies($resolved)] as $dependency) {
                $this->modules[$dependency->value] = true;
            }
        } else {
            foreach ([$resolved, ...$catalogue->transitiveDependents($resolved)] as $dependent) {
                $this->modules[$dependent->value] = false;
            }
        }

        $this->preset = $this->matchingPreset() ?? 'custom';
    }

    public function save(ModuleFlags $flags, ModuleCatalogue $catalogue, AuditLogger $audit): void
    {
        abort_unless(Auth::user()?->can(config('admin.gate')), 403);
        $this->ensureCanManage();

        $before = $flags->all();
        $states = [];

        foreach (HrModule::cases() as $module) {
            if ($flags->locked($module)) {
                continue;
            }

            $states[$module->value] = (bool) ($this->modules[$module->value] ?? false);
        }

        foreach (HrModule::cases() as $module) {
            if (empty($states[$module->value])) {
                continue;
            }

            foreach ($catalogue->transitiveDependencies($module) as $dependency) {
                if (! $flags->locked($dependency)) {
                    $states[$dependency->value] = true;
                }
            }
        }

        $changed = $flags->setMany($states);
        $flags->markConfigured();

        $audit->record(
            'modules.configured',
            before: $before,
            after: $flags->all(),
            metadata: ['preset' => $this->preset, 'changed' => array_map(
                fn (HrModule $module): string => $module->value,
                $changed,
            )],
            description: 'Updated the installation HR modules',
        );

        $this->configured = true;

        session()->flash('admin.saved', count($changed) === 0
            ? 'Module selection saved.'
            : count($changed).' module'.(count($changed) === 1 ? '' : 's').' updated.');

        $this->redirectRoute('admin.setup.modules');
    }

    public function render()
    {
        $flags = app(ModuleFlags::class);
        $catalogue = app(ModuleCatalogue::class);

        return view('livewire.admin.setup.modules', [
            'canManage' => app(ModuleAccess::class)->canManage(Auth::user()),
            'presets' => ModulePreset::cases(),
            'groups' => $catalogue->grouped(),
            'locks' => collect(HrModule::cases())
                ->filter(fn (HrModule $module): bool => $flags->locked($module))
                ->mapWithKeys(fn (HrModule $module): array => [$module->value => true])
                ->all(),
            'dependencies' => collect(HrModule::cases())
                ->mapWithKeys(fn (HrModule $module): array => [
                    $module->value => array_map(
                        fn (HrModule $dependency): string => $dependency->label(),
                        $catalogue->transitiveDependencies($module),
                    ),
                ])
                ->all(),
            'dependents' => collect(HrModule::cases())
                ->mapWithKeys(fn (HrModule $module): array => [
                    $module->value => array_map(
                        fn (HrModule $dependent): string => $dependent->label(),
                        $catalogue->transitiveDependents($module),
                    ),
                ])
                ->all(),
        ])->title('Choose modules');
    }

    private function ensureCanManage(): void
    {
        abort_unless(app(ModuleAccess::class)->canManage(Auth::user()), 403);
    }

    private function matchingPreset(): ?string
    {
        $enabled = array_keys(array_filter($this->modules));
        sort($enabled);

        foreach (ModulePreset::cases() as $preset) {
            $wanted = array_map(fn (HrModule $module): string => $module->value, $preset->modules());
            sort($wanted);

            if ($wanted === $enabled) {
                return $preset->value;
            }
        }

        return null;
    }
}
