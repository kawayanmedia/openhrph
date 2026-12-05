@php
    $money = fn ($value): string => currency_symbol().number_format((float) $value, 2);
    $typeLabels = [
        \App\Models\Payroll::TYPE_REGULAR => 'Regular payroll',
        \App\Models\Payroll::TYPE_THIRTEENTH_MONTH => '13th month',
        \App\Models\Payroll::TYPE_FINAL_PAY => 'Final pay',
        \App\Models\Payroll::TYPE_ANNUAL_ADJUSTMENT => 'Annual adjustment',
    ];
@endphp

<div class="space-y-6">
    @if (session('status'))
        <div class="rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-800 dark:border-teal-500/30 dark:bg-teal-500/10 dark:text-teal-200">
            {{ session('status') }}
        </div>
    @endif

    <section class="grid gap-4 sm:grid-cols-3">
        <div class="ui-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Year-to-date gross</p>
            <p class="mt-2 text-2xl font-semibold text-navy-900 dark:text-white">{{ $money(($ytd?->gross_earned ?? 0) / 100) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ now()->year }} payroll earnings</p>
        </div>
        <div class="ui-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Year-to-date tax</p>
            <p class="mt-2 text-2xl font-semibold text-navy-900 dark:text-white">{{ $money(($ytd?->tax_withheld ?? 0) / 100) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Withholding tax withheld</p>
        </div>
        <div class="ui-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Year-to-date contributions</p>
            <p class="mt-2 text-2xl font-semibold text-navy-900 dark:text-white">{{ $money(($ytd?->contributions ?? 0) / 100) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Employee statutory share</p>
        </div>
    </section>

    @if ($latest)
        <section class="ui-card overflow-hidden">
            <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-navy-800">
                <div>
                    <h2 class="text-base font-semibold text-navy-900 dark:text-white">Latest payslip</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        {{ $latest->payroll?->date_from?->toFormattedDateString() }} – {{ $latest->payroll?->date_to?->toFormattedDateString() }}
                    </p>
                </div>
                <a href="{{ route('portal.payslips.download', $latest) }}" class="ui-btn-primary">Download payslip</a>
            </div>
            <dl class="grid grid-cols-2 divide-x divide-slate-200 sm:grid-cols-4 dark:divide-navy-800">
                <div class="px-5 py-4">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Gross</dt>
                    <dd class="mt-1 font-semibold text-navy-900 dark:text-white">{{ $money($latest->gross_income) }}</dd>
                </div>
                <div class="px-5 py-4">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Deductions</dt>
                    <dd class="mt-1 font-semibold text-navy-900 dark:text-white">{{ $money($latest->total_deductions) }}</dd>
                </div>
                <div class="px-5 py-4">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Net pay</dt>
                    <dd class="mt-1 font-semibold text-teal-700 dark:text-teal-300">{{ $money($latest->net_pay) }}</dd>
                </div>
                <div class="px-5 py-4">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pay date</dt>
                    <dd class="mt-1 font-semibold text-navy-900 dark:text-white">{{ $latest->payroll?->payroll_date?->toFormattedDateString() ?? '—' }}</dd>
                </div>
            </dl>
        </section>
    @endif

    <section class="ui-card p-5 sm:p-6">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="text-lg font-semibold text-navy-900 dark:text-white">Payroll history</h2>
                <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">Approved and closed payroll runs only.</p>
            </div>
        </div>

        @if ($payslips->isEmpty())
            <p class="mt-4 text-sm text-slate-500 dark:text-slate-400">No payslips are available yet. Payslips appear once payroll is approved.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="ui-table min-w-full">
                    <thead>
                        <tr>
                            <th class="ui-th">Period</th>
                            <th class="ui-th">Type</th>
                            <th class="ui-th text-right">Gross</th>
                            <th class="ui-th text-right">Deductions</th>
                            <th class="ui-th text-right">Net pay</th>
                            <th class="ui-th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payslips as $detail)
                            <tr wire:key="payslip-{{ $detail->getKey() }}">
                                <td class="ui-td">
                                    <p class="font-medium text-navy-900 dark:text-white">
                                        {{ $detail->payroll?->date_from?->toFormattedDateString() }} – {{ $detail->payroll?->date_to?->toFormattedDateString() }}
                                    </p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        Pay date {{ $detail->payroll?->payroll_date?->toFormattedDateString() ?? '—' }}
                                    </p>
                                </td>
                                <td class="ui-td">{{ $typeLabels[$detail->payroll?->type] ?? ucfirst(str_replace('_', ' ', (string) $detail->payroll?->type)) }}</td>
                                <td class="ui-td text-right tabular-nums">{{ $money($detail->gross_income) }}</td>
                                <td class="ui-td text-right tabular-nums">{{ $money($detail->total_deductions) }}</td>
                                <td class="ui-td text-right font-semibold tabular-nums">{{ $money($detail->net_pay) }}</td>
                                <td class="ui-td text-right">
                                    <a href="{{ route('portal.payslips.download', $detail) }}" class="ui-btn-secondary text-xs">Download</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
