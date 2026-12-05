@php
    $money = fn ($value): string => currency_symbol().number_format((float) $value, 2);
@endphp

<div class="space-y-6">
    <section class="grid gap-4 sm:grid-cols-2">
        <div class="ui-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Outstanding balance</p>
            <p class="mt-2 text-2xl font-semibold text-navy-900 dark:text-white">{{ $money($totalBalance) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $activeLoans->count() }} active {{ \Illuminate\Support\Str::plural('loan', $activeLoans->count()) }}</p>
        </div>
        <div class="ui-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Monthly amortization</p>
            <p class="mt-2 text-2xl font-semibold text-navy-900 dark:text-white">{{ $money($activeLoans->sum(fn (\App\Models\EmployeeLoan $loan): float => (float) $loan->monthly_amortization)) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Total across active loans</p>
        </div>
    </section>

    <section class="ui-card p-5 sm:p-6">
        <h2 class="text-lg font-semibold text-navy-900 dark:text-white">Loans and amortizations</h2>
        <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">Company and statutory loans recorded against your employment.</p>

        @if ($loans->isEmpty())
            <p class="mt-4 text-sm text-slate-500 dark:text-slate-400">No loans are recorded.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="ui-table min-w-full">
                    <thead>
                        <tr>
                            <th class="ui-th">Loan</th>
                            <th class="ui-th">Reference</th>
                            <th class="ui-th text-right">Principal</th>
                            <th class="ui-th text-right">Balance</th>
                            <th class="ui-th text-right">Monthly</th>
                            <th class="ui-th">Repayment</th>
                            <th class="ui-th">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($loans as $loan)
                            <tr wire:key="loan-{{ $loan->getKey() }}">
                                <td class="ui-td">
                                    <p class="font-medium text-navy-900 dark:text-white">{{ $loan->loan?->name ?? $loan->type ?? 'Loan' }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $loan->sss_loan_type ?: $loan->hdmf_loan_type ?: '—' }}</p>
                                </td>
                                <td class="ui-td">{{ $loan->reference_number ?: '—' }}</td>
                                <td class="ui-td text-right tabular-nums">{{ $money($loan->amount) }}</td>
                                <td class="ui-td text-right font-semibold tabular-nums">{{ $money($loan->balance) }}</td>
                                <td class="ui-td text-right tabular-nums">{{ $money($loan->monthly_amortization) }}</td>
                                <td class="ui-td text-xs text-slate-500 dark:text-slate-400">
                                    {{ $loan->repayment_start_date?->toFormattedDateString() ?? '—' }}
                                    @if ($loan->repayment_end_date)
                                        <br>to {{ $loan->repayment_end_date->toFormattedDateString() }}
                                    @endif
                                </td>
                                <td class="ui-td">
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide {{ $loan->is_active ? 'bg-teal-50 text-teal-700 dark:bg-teal-500/10 dark:text-teal-300' : 'bg-slate-100 text-slate-600 dark:bg-navy-800 dark:text-slate-300' }}">
                                        {{ $loan->is_active ? 'Active' : 'Closed' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
