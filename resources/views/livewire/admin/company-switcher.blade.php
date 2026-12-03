<div>
@if ($companies->count() > 1 || $canCreateCompany)
    <div class="relative" x-data="{ open: false }">
        <button type="button"
                @click="open = ! open"
                class="inline-flex h-9 items-center gap-2 rounded-lg border border-slate-200 px-3 text-sm font-medium text-slate-600 hover:bg-slate-50 dark:border-navy-700 dark:text-slate-300 dark:hover:bg-navy-800">
            <span class="h-1.5 w-1.5 rounded-full bg-teal-500"></span>
            <span class="max-w-40 truncate">
                {{ $companies->firstWhere('id', (int) $activeCompanyId)?->name ?? 'Select company' }}
            </span>
            <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
            </svg>
        </button>

        <div x-show="open"
             x-cloak
             @click.outside="open = false"
             class="absolute right-0 z-50 mt-2 w-64 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 shadow-panel dark:border-navy-700 dark:bg-navy-900">
            @foreach ($companies as $company)
                <button type="button"
                        wire:click="switchTo({{ $company->id }})"
                        class="flex w-full items-center justify-between px-4 py-2 text-left text-sm {{ (int) $company->id === (int) $activeCompanyId ? 'bg-slate-50 font-semibold text-teal-700 dark:bg-navy-800 dark:text-teal-300' : 'text-slate-700 dark:text-slate-200' }} hover:bg-slate-50 dark:hover:bg-navy-800">
                    <span class="truncate">{{ $company->name }}</span>
                    @if ((int) $company->id === (int) $activeCompanyId)
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    @endif
                </button>
            @endforeach

            @if ($canCreateCompany)
                <div class="mt-1 border-t border-slate-100 dark:border-navy-800">
                    <button type="button"
                            wire:click="openCreate"
                            @click="open = false"
                            class="flex w-full items-center gap-2 px-4 py-2.5 text-left text-sm font-medium text-teal-700 hover:bg-slate-50 dark:text-teal-300 dark:hover:bg-navy-800">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Create new company
                    </button>
                </div>
            @endif
        </div>
    </div>

    @if ($creating)
        @teleport('body')
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4"
             role="dialog"
             aria-modal="true"
             aria-labelledby="create-company-title"
             @keydown.escape.window="$wire.cancelCreate()">
            <div class="absolute inset-0 bg-navy-950/60 backdrop-blur-sm" wire:click="cancelCreate"></div>

            <form wire:submit="createCompany"
                  class="relative w-full max-w-md overflow-hidden rounded-xl border border-slate-200 bg-white shadow-panel dark:border-navy-700 dark:bg-navy-900">
                <div class="border-b border-slate-100 px-5 py-4 dark:border-navy-800">
                    <h2 id="create-company-title" class="text-base font-semibold text-navy-900 dark:text-white">Create company</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        Add another company under your account. Statutory details can be completed later.
                    </p>
                </div>

                <div class="space-y-4 px-5 py-4">
                    <x-admin.field label="Company name" :error="'newCompanyName'" :id="'new-company-name'" required>
                        <input id="new-company-name"
                               type="text"
                               wire:model="newCompanyName"
                               placeholder="e.g. Beta Holdings"
                               x-init="$el.focus()"
                               @error('newCompanyName') aria-invalid="true" @enderror
                               class="ui-input">
                    </x-admin.field>

                    <x-admin.field label="Code" :error="'newCompanyCode'" :id="'new-company-code'"
                                   help="Optional short reference used in reports.">
                        <input id="new-company-code"
                               type="text"
                               wire:model="newCompanyCode"
                               placeholder="e.g. BETA"
                               @error('newCompanyCode') aria-invalid="true" @enderror
                               class="ui-input">
                    </x-admin.field>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3 dark:border-navy-800 dark:bg-navy-950">
                    <button type="button" wire:click="cancelCreate" class="ui-btn-secondary">
                        Cancel
                    </button>
                    <button type="submit" class="ui-btn-primary" wire:loading.attr="disabled" wire:target="createCompany">
                        <svg wire:loading wire:target="createCompany" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z"></path>
                        </svg>
                        <span wire:loading.remove wire:target="createCompany">Create company</span>
                        <span wire:loading wire:target="createCompany">Creating…</span>
                    </button>
                </div>
            </form>
        </div>
        @endteleport
    @endif
@endif
</div>
