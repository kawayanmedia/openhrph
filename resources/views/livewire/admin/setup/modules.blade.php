<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-navy-900 dark:text-white">Choose your modules</h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-500 dark:text-slate-400">
                Turn on only what your team uses. Hidden modules disappear from the menu and their screens,
                but the records you already have are kept.
            </p>
        </div>

        @if ($configured)
            <span class="rounded-full bg-teal-50 px-3 py-1 text-xs font-medium text-teal-700 dark:bg-teal-500/10 dark:text-teal-300">
                Modules configured
            </span>
        @else
            <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                Not configured yet
            </span>
        @endif
    </div>

    @unless ($canManage)
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50/70 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            Only a company owner or platform administrator can change the installation's modules. You can review the
            selection here.
        </div>
    @endunless

    <div class="mb-6 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600 dark:border-navy-700 dark:bg-navy-900 dark:text-slate-300">
        Core HR — employees, organisation structure, attendance, leave, payroll and reports — is always on.
        The modules below add optional capability on top of it. A disabled module keeps its data and comes back
        unchanged when you switch it on again.
    </div>

    <div class="mb-6">
        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Start from a bundle</h2>

        @if ($preset === 'custom')
            <p class="mb-2 text-xs text-slate-500 dark:text-slate-400">Custom selection — choose a bundle to reset it.</p>
        @endif

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
            @foreach ($presets as $option)
                <button type="button"
                        wire:click="applyPreset('{{ $option->value }}')"
                        wire:loading.attr="disabled"
                        wire:target="applyPreset"
                        @disabled(! $canManage)
                        @class([
                            'rounded-xl border p-4 text-left transition',
                            'border-teal-500 bg-teal-50/60 ring-1 ring-teal-500 dark:border-teal-400 dark:bg-teal-500/10' => $preset === $option->value,
                            'border-slate-200 bg-white hover:border-teal-300 dark:border-navy-700 dark:bg-navy-900 dark:hover:border-teal-500/60' => $preset !== $option->value,
                            'disabled:cursor-not-allowed disabled:opacity-60' => ! $canManage,
                        ])>
                    <span class="block text-sm font-semibold text-navy-900 dark:text-white">{{ $option->label() }}</span>
                    <span class="mt-1 block text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ $option->description() }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <form wire:submit="save">
        <div class="ui-form-card">
            <div class="ui-form-card-header">
                <h2 class="text-base font-semibold text-navy-900 dark:text-white">Optional modules</h2>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Changes apply to every company in the installation. Modules pinned by .env cannot be changed here.
                </p>
            </div>

            <div class="divide-y divide-slate-100 dark:divide-navy-800">
                @foreach ($groups as $group)
                    <div class="px-6 py-4">
                        <div class="mb-3">
                            <h3 class="text-sm font-semibold text-navy-900 dark:text-white">{{ $group['category']->label() }}</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $group['category']->description() }}</p>
                        </div>

                        <ul class="space-y-3">
                            @foreach ($group['modules'] as $module)
                                <li class="flex items-start justify-between gap-4" wire:key="module-{{ $module->value }}">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-medium text-navy-900 dark:text-white">{{ $module->label() }}</p>
                                            @if (! empty($locks[$module->value]))
                                                <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                                    Set by .env
                                                </span>
                                            @endif
                                            @if (! empty($dependencies[$module->value]))
                                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-600 dark:bg-navy-800 dark:text-slate-400">
                                                    Requires {{ implode(', ', $dependencies[$module->value]) }}
                                                </span>
                                            @endif
                                        </div>
                                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $module->description() }}</p>
                                        @if (! empty($dependents[$module->value]))
                                            <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">
                                                Turning this off also turns off {{ implode(', ', $dependents[$module->value]) }}.
                                            </p>
                                        @endif
                                    </div>

                                    <button type="button"
                                            wire:click="toggleModule('{{ $module->value }}')"
                                            wire:loading.attr="disabled"
                                            wire:target="toggleModule('{{ $module->value }}')"
                                            role="switch"
                                            aria-checked="{{ ! empty($modules[$module->value]) ? 'true' : 'false' }}"
                                            aria-label="{{ ! empty($modules[$module->value]) ? 'Disable' : 'Enable' }} the {{ $module->label() }} module"
                                            @disabled(! $canManage || ! empty($locks[$module->value]))
                                            @if (! empty($locks[$module->value])) title="Pinned by HR_MODULES_DISABLED / HR_MODULES_ENABLED in .env" @endif
                                            @class([
                                                'relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition',
                                                'bg-teal-600' => ! empty($modules[$module->value]),
                                                'bg-slate-300 dark:bg-navy-700' => empty($modules[$module->value]),
                                                'disabled:cursor-not-allowed disabled:opacity-50' => ! $canManage || ! empty($locks[$module->value]),
                                            ])>
                                        <span @class([
                                            'inline-block h-5 w-5 transform rounded-full bg-white shadow-sm transition',
                                            'translate-x-5' => ! empty($modules[$module->value]),
                                            'translate-x-0.5' => empty($modules[$module->value]),
                                        ])></span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>

            <div class="ui-form-footer">
                <p class="mr-auto hidden text-xs text-slate-500 dark:text-slate-400 sm:block">
                    You can change this later in Settings → Features.
                </p>
                @if ($canManage)
                    <button type="submit" wire:loading.attr="disabled" wire:target="save" class="ui-btn-primary">
                        <span wire:loading.remove wire:target="save">Save modules</span>
                        <span wire:loading wire:target="save">Saving…</span>
                    </button>
                @endif
            </div>
        </div>
    </form>
</div>
