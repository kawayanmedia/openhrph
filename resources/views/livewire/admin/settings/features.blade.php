<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-navy-900 dark:text-white">Features settings</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Turn whole HR modules on or off for this installation.
            </p>
        </div>
    </div>

    <div class="flex flex-col gap-6 lg:flex-row">
        <aside class="w-full shrink-0 lg:w-60">
            @include('livewire.admin.settings.nav')
        </aside>

        <div class="min-w-0 flex-1 space-y-6">
            <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600 dark:border-navy-700 dark:bg-navy-900 dark:text-slate-300">
                A disabled module disappears from the sidebar and its screens return 404. Existing records are
                kept, so switching the module back on restores access to the same data. Modules pinned in
                <code class="rounded bg-slate-200 px-1 py-0.5 font-mono text-[11px] dark:bg-navy-800">HR_MODULES_DISABLED</code>
                or
                <code class="rounded bg-slate-200 px-1 py-0.5 font-mono text-[11px] dark:bg-navy-800">HR_MODULES_ENABLED</code>
                are controlled by the environment and cannot be switched here.
            </div>

            @unless ($canManageModules)
                <div class="rounded-lg border border-amber-200 bg-amber-50/70 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                    Only a company owner or platform administrator can change the installation's modules. You can review
                    the current selection here.
                </div>
            @endunless

            <div class="ui-form-card">
                <div class="ui-form-card-header flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-navy-900 dark:text-white">HR modules</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            Changes apply to every company in the installation.
                        </p>
                    </div>
                    <a href="{{ route('admin.setup.modules') }}" class="ui-btn-secondary">Choose modules</a>
                </div>

                @php($idleModules = collect($modules)->filter(fn (array $module): bool => $module['enabled'] && $module['idle']))

                @if ($idleModules->isNotEmpty())
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-amber-100 bg-amber-50/60 px-6 py-3 text-sm text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-200">
                        <p class="min-w-0">
                            <span class="font-medium">{{ $idleModules->count() }} enabled {{ \Illuminate\Support\Str::plural('module', $idleModules->count()) }} not used in 90 days:</span>
                            {{ $idleModules->pluck('label')->implode(', ') }}.
                            Hiding them keeps the menu focused; their records are kept.
                        </p>
                        @if ($canManageModules)
                            <button type="button"
                                    wire:click="hideUnusedModules"
                                    wire:confirm="Hide these unused modules? Their records are kept and you can switch them back on."
                                    class="shrink-0 rounded-lg border border-amber-300 bg-white px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-50 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
                                Hide unused
                            </button>
                        @endif
                    </div>
                @endif

                @foreach (collect($modules)->groupBy('category') as $category => $categoryModules)
                    <div class="border-t border-slate-100 px-6 py-4 dark:border-navy-800">
                        <h3 class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ $category }}</h3>

                        <ul class="space-y-4">
                            @foreach ($categoryModules as $module)
                                <li class="flex items-start justify-between gap-4" wire:key="module-{{ $module['module']->value }}">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-semibold text-navy-900 dark:text-white">{{ $module['label'] }}</p>
                                            <span class="{{ $module['enabled']
                                                    ? 'bg-teal-50 text-teal-700 dark:bg-teal-500/10 dark:text-teal-300'
                                                    : 'bg-slate-100 text-slate-600 dark:bg-navy-800 dark:text-slate-400' }}
                                                    rounded-full px-2 py-0.5 text-[11px] font-medium">
                                                {{ $module['enabled'] ? 'Enabled' : 'Disabled' }}
                                            </span>
                                            @if ($module['locked'])
                                                <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                                    Set by .env
                                                </span>
                                            @endif
                                            @if (! empty($module['requires']))
                                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-600 dark:bg-navy-800 dark:text-slate-400">
                                                    Requires {{ implode(', ', $module['requires']) }}
                                                </span>
                                            @endif
                                        </div>
                                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $module['description'] }}</p>
                                        <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">
                                            {{ $module['last_used'] ? 'Last used '.$module['last_used']->diffForHumans() : 'Not used yet' }}
                                            @if ($module['enabled'] && $module['idle'])
                                                · <span class="font-medium text-amber-600 dark:text-amber-400">Unused</span>
                                            @endif
                                        </p>
                                        @if (! empty($module['unlocks']))
                                            <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">
                                                Turning this off also turns off {{ implode(', ', $module['unlocks']) }}.
                                            </p>
                                        @endif
                                        <p class="mt-1 font-mono text-[11px] text-slate-400 dark:text-slate-500">{{ $module['feature'] }}</p>
                                    </div>

                                    <button type="button"
                                            wire:click="toggleModule('{{ $module['module']->value }}')"
                                            wire:loading.attr="disabled"
                                            wire:target="toggleModule('{{ $module['module']->value }}')"
                                            role="switch"
                                            aria-checked="{{ $module['enabled'] ? 'true' : 'false' }}"
                                            aria-label="{{ $module['enabled'] ? 'Disable' : 'Enable' }} the {{ $module['label'] }} module"
                                            @disabled(! $canManageModules || $module['locked'])
                                            @if ($module['locked']) title="Pinned by HR_MODULES_DISABLED / HR_MODULES_ENABLED in .env" @endif
                                            class="{{ $module['enabled'] ? 'bg-teal-600' : 'bg-slate-300 dark:bg-navy-700' }}
                                                   relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition
                                                   focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-600 disabled:cursor-not-allowed disabled:opacity-50">
                                        <span class="{{ $module['enabled'] ? 'translate-x-5' : 'translate-x-0.5' }}
                                                     inline-block h-5 w-5 transform rounded-full bg-white shadow-sm transition"></span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
