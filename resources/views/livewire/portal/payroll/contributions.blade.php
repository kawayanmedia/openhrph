@php
    $money = fn ($value): string => currency_symbol().number_format((float) $value, 2);
    $employeeTotal = $contributionLines->sum('employee');
    $employerTotal = $contributionLines->sum('employer');
@endphp

<div class="space-y-6">
    <section class="grid gap-4 sm:grid-cols-3">
        <div class="ui-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">YTD gross</p>
            <p class="mt-2 text-2xl font-semibold text-navy-900 dark:text-white">{{ $money(($ytd?->gross_earned ?? 0) / 100) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ now()->year }}</p>
        </div>
        <div class="ui-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">YTD taxable income</p>
            <p class="mt-2 text-2xl font-semibold text-navy-900 dark:text-white">{{ $money(($ytd?->taxable_income ?? 0) / 100) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ now()->year }}</p>
        </div>
        <div class="ui-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">YTD contributions</p>
            <p class="mt-2 text-2xl font-semibold text-navy-900 dark:text-white">{{ $money(($ytd?->contributions ?? 0) / 100) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Employee share</p>
        </div>
    </section>

    <section class="ui-card p-5 sm:p-6">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="text-lg font-semibold text-navy-900 dark:text-white">Latest contributions</h2>
                <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                    @if ($latest)
                        {{ $latest->payroll?->date_from?->toFormattedDateString() }} – {{ $latest->payroll?->date_to?->toFormattedDateString() }}
                    @else
                        No approved payroll yet.
                    @endif
                </p>
            </div>
        </div>

        @if ($contributionLines->isEmpty())
            <p class="mt-4 text-sm text-slate-500 dark:text-slate-400">No statutory contributions are recorded for the latest payroll.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="ui-table min-w-full">
                    <thead>
                        <tr>
                            <th class="ui-th">Contribution</th>
                            <th class="ui-th text-right">Employee</th>
                            <th class="ui-th text-right">Employer</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($contributionLines as $line)
                            <tr wire:key="contribution-{{ $loop->index }}">
                                <td class="ui-td font-medium text-navy-900 dark:text-white">{{ $line['label'] }}</td>
                                <td class="ui-td text-right tabular-nums">{{ $money($line['employee']) }}</td>
                                <td class="ui-td text-right tabular-nums">{{ $money($line['employer']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-slate-200 dark:border-navy-800">
                            <th class="ui-td text-left font-semibold text-navy-900 dark:text-white">Total</th>
                            <th class="ui-td text-right font-semibold tabular-nums text-navy-900 dark:text-white">{{ $money($employeeTotal) }}</th>
                            <th class="ui-td text-right font-semibold tabular-nums text-navy-900 dark:text-white">{{ $money($employerTotal) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </section>

    <section class="ui-card p-5 sm:p-6">
        <h2 class="text-base font-semibold text-navy-900 dark:text-white">Contribution history</h2>

        @if ($history->isEmpty())
            <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">No payroll history is available.</p>
        @else
            <div class="mt-3 overflow-x-auto">
                <table class="ui-table min-w-full">
                    <thead>
                        <tr>
                            <th class="ui-th">Period</th>
                            <th class="ui-th text-right">Employee share</th>
                            <th class="ui-th text-right">Employer share</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($history as $detail)
                            <tr wire:key="contribution-history-{{ $detail->getKey() }}">
                                <td class="ui-td">
                                    {{ $detail->payroll?->date_from?->toFormattedDateString() }} – {{ $detail->payroll?->date_to?->toFormattedDateString() }}
                                </td>
                                <td class="ui-td text-right tabular-nums">{{ $money($detail->total_employee) }}</td>
                                <td class="ui-td text-right tabular-nums">{{ $money($detail->total_employer) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
