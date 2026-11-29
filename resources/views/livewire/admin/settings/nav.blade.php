@php
    $settingsNavClass = fn (bool $active): string => $active
        ? 'bg-teal-50 font-semibold text-teal-800 dark:bg-teal-500/10 dark:text-teal-300'
        : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-navy-800 dark:hover:text-white';
@endphp

<nav class="ui-card overflow-hidden p-1.5" aria-label="Settings sections">
    @foreach ($pages as $key => $label)
        <a href="{{ url(config('admin.path') . '/settings/' . $key) }}"
           class="{{ $settingsNavClass($page === $key) }} flex items-center justify-between rounded-lg px-3 py-2.5 text-sm transition">
            <span>{{ $label }} settings</span>
            @if ($page === $key)
                <span class="h-1.5 w-1.5 rounded-full bg-teal-500" aria-hidden="true"></span>
            @endif
        </a>
    @endforeach
</nav>
