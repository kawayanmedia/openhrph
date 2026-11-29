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

            <div class="ui-form-card">
                <div class="ui-form-card-header">
                    <h2 class="text-base font-semibold text-navy-900 dark:text-white">HR modules</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        Changes apply to every company in the installation.
                    </p>
                </div>

                <ul class="divide-y divide-slate-100 dark:divide-navy-800">
                    @foreach ($modules as $module)
                        <li class="flex items-start justify-between gap-4 px-6 py-4" wire:key="module-{{ $module['module']->value }}">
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
                                </div>
                                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $module['description'] }}</p>
                                <p class="mt-1 font-mono text-[11px] text-slate-400 dark:text-slate-500">{{ $module['feature'] }}</p>
                            </div>

                            <button type="button"
                                    wire:click="toggleModule('{{ $module['module']->value }}')"
                                    wire:loading.attr="disabled"
                                    wire:target="toggleModule"
                                    role="switch"
                                    aria-checked="{{ $module['enabled'] ? 'true' : 'false' }}"
                                    aria-label="{{ $module['enabled'] ? 'Disable' : 'Enable' }} the {{ $module['label'] }} module"
                                    @disabled($module['locked'])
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
        </div>
    </div>
</div>
