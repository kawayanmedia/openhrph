<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-navy-900 dark:text-white">Customize navigation</h1>
            <p class="mt-1 max-w-2xl text-sm text-slate-500 dark:text-slate-400">
                Pin the screens you use every day to the top of the sidebar. Pins are private to you and this company;
                entries from hidden modules or restricted areas never appear here.
            </p>
        </div>

        @if (! empty($pinned))
            <button type="button" wire:click="clearPins" class="ui-btn-secondary">Clear pins</button>
        @endif
    </div>

    <div class="ui-form-card">
        <div class="ui-form-card-header">
            <h2 class="text-base font-semibold text-navy-900 dark:text-white">{{ count($pinned) }} pinned</h2>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                Toggle any entry below. Pinning does not change permissions or module settings.
            </p>
        </div>

        <div class="divide-y divide-slate-100 dark:divide-navy-800">
            @foreach ($items as $section => $entries)
                <div class="px-6 py-4" wire:key="nav-section-{{ \Illuminate\Support\Str::slug($section) }}">
                    <h3 class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ $section }}</h3>

                    <ul class="grid grid-cols-1 gap-1 sm:grid-cols-2">
                        @foreach ($entries as $entry)
                            @php($isPinned = in_array($entry['key'], $pinned, true))
                            <li class="flex items-center justify-between gap-3 rounded-lg px-2 py-1.5 hover:bg-slate-50 dark:hover:bg-navy-800"
                                wire:key="nav-item-{{ $entry['key'] }}">
                                <a href="{{ $entry['url'] }}" class="min-w-0 truncate text-sm text-slate-700 dark:text-slate-200">
                                    {{ $entry['label'] }}
                                </a>

                                <button type="button"
                                        wire:click="togglePin('{{ $entry['key'] }}')"
                                        class="{{ $isPinned
                                                ? 'bg-teal-50 text-teal-700 dark:bg-teal-500/10 dark:text-teal-300'
                                                : 'bg-slate-100 text-slate-500 hover:bg-slate-200 dark:bg-navy-800 dark:text-slate-400' }}
                                                shrink-0 rounded-full px-2.5 py-1 text-[11px] font-medium">
                                    {{ $isPinned ? 'Pinned' : 'Pin' }}
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
</div>
