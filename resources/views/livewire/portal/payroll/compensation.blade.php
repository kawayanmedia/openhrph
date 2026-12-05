@php
    $money = fn ($value): string => currency_symbol().number_format((float) $value, 2);
    $mask = function (?string $value): string {
        $value = trim((string) $value);

        return $value === '' ? '—' : str_repeat('*', max(0, strlen($value) - 4)).substr($value, -4);
    };
@endphp

<div class="space-y-6">
    <section class="ui-card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4 dark:border-navy-800">
            <h2 class="text-base font-semibold text-navy-900 dark:text-white">Salary</h2>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Your current employment and pay details.</p>
        </div>

        <dl class="grid grid-cols-2 divide-x divide-y divide-slate-200 sm:grid-cols-4 dark:divide-navy-800">
            <div class="px-5 py-4">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Basic salary</dt>
                <dd class="mt-1 text-lg font-semibold text-navy-900 dark:text-white">{{ $money(($employee->basic_salary ?? 0) / 100) }}</dd>
                <dd class="text-[11px] text-slate-500 dark:text-slate-400">{{ $employee->payment_type === \App\Models\Employee::PAYMENT_TYPE_DAILY ? 'Daily rate' : 'Monthly rate' }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Daily rate</dt>
                <dd class="mt-1 text-lg font-semibold text-navy-900 dark:text-white">{{ $money(($employee->daily_rate ?? 0) / 100) }}</dd>
                <dd class="text-[11px] text-slate-500 dark:text-slate-400">Per working day</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Position</dt>
                <dd class="mt-1 font-semibold text-navy-900 dark:text-white">{{ $employee->position ?: '—' }}</dd>
                <dd class="text-[11px] text-slate-500 dark:text-slate-400">{{ $employee->department?->name ?: $employee->office?->name ?: 'Unassigned' }}</dd>
            </div>
            <div class="px-5 py-4">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Employment</dt>
                <dd class="mt-1 font-semibold text-navy-900 dark:text-white">{{ $employee->employmentType?->name ?: 'Employee' }}</dd>
                <dd class="text-[11px] text-slate-500 dark:text-slate-400">Since {{ $employment?->start_date?->toFormattedDateString() ?? $employee->date_hired?->toFormattedDateString() ?? '—' }}</dd>
            </div>
        </dl>
    </section>

    <section class="ui-card p-5 sm:p-6">
        <h2 class="text-lg font-semibold text-navy-900 dark:text-white">Compensation lines</h2>
        <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">Active allowances, bonuses, and commissions recorded for you.</p>

        @if (count($compensations) === 0)
            <p class="mt-4 text-sm text-slate-500 dark:text-slate-400">No active compensation lines are recorded.</p>
        @else
            <div class="mt-4 space-y-5">
                @foreach ($compensations as $group => $lines)
                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $group }}</h3>
                        <div class="mt-2 divide-y divide-slate-100 dark:divide-navy-800">
                            @foreach ($lines as $line)
                                <div class="flex flex-wrap items-center justify-between gap-2 py-2.5" wire:key="compensation-{{ $line['id'] }}">
                                    <div>
                                        <p class="text-sm font-medium text-navy-900 dark:text-white">{{ $line['name'] }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $line['period'] }}</p>
                                    </div>
                                    <p class="text-sm font-semibold tabular-nums text-navy-900 dark:text-white">{{ $money($line['amount']) }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="ui-card p-5 sm:p-6">
        <h2 class="text-base font-semibold text-navy-900 dark:text-white">Payment details</h2>
        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Bank</dt>
                <dd class="mt-1 text-sm text-navy-900 dark:text-white">{{ $employee->bank?->name ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Account number</dt>
                <dd class="mt-1 text-sm text-navy-900 dark:text-white">{{ $mask($employee->bank_account_number) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Account name</dt>
                <dd class="mt-1 text-sm text-navy-900 dark:text-white">{{ $employee->bank_account_name ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Payment mode</dt>
                <dd class="mt-1 text-sm text-navy-900 dark:text-white">{{ ucfirst(str_replace('_', ' ', (string) $employee->pay_mode)) ?: '—' }}</dd>
            </div>
        </dl>
    </section>
</div>
