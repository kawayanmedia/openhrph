@php
    $mask = function (?string $value): string {
        $value = trim((string) $value);

        return $value === '' ? '—' : str_repeat('*', max(0, strlen($value) - 4)).substr($value, -4);
    };
@endphp

<div class="space-y-6">
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="ui-card p-5 sm:p-6 lg:col-span-2">
            <h2 class="text-lg font-semibold text-navy-900 dark:text-white">Contact information</h2>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">Keep your address and emergency contact current. Official employment and government details are maintained by HR.</p>

            <form wire:submit="save" class="mt-5 space-y-4">
                <div>
                    <label for="res_address" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Residential address</label>
                    <input id="res_address" type="text" wire:model="res_address" maxlength="200"
                           class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500 dark:border-navy-700 dark:bg-navy-950 dark:text-white">
                    @error('res_address') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="emergency_contact" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Emergency contact person</label>
                        <input id="emergency_contact" type="text" wire:model="emergency_contact" maxlength="32"
                               class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500 dark:border-navy-700 dark:bg-navy-950 dark:text-white">
                        @error('emergency_contact') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="emergency_contact_no" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Emergency contact number</label>
                        <input id="emergency_contact_no" type="text" wire:model="emergency_contact_no" maxlength="32"
                               class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500 dark:border-navy-700 dark:bg-navy-950 dark:text-white">
                        @error('emergency_contact_no') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <button type="submit" class="ui-btn-primary" wire:loading.attr="disabled">Save changes</button>
                    <span wire:loading class="text-xs text-slate-500 dark:text-slate-400">Saving…</span>
                </div>
            </form>
        </section>

        <section class="ui-card p-5 sm:p-6">
            <h2 class="text-base font-semibold text-navy-900 dark:text-white">Official details</h2>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Contact HR to correct these.</p>

            <dl class="mt-4 space-y-3 text-sm">
                @foreach ([
                    'Full name' => trim(($employee->first_name ?? '').' '.($employee->middle_name ?? '').' '.($employee->last_name ?? '')),
                    'Employee number' => $employee->employee_number,
                    'Position' => $employee->position,
                    'Department' => $employee->department?->name,
                    'Office' => $employee->office?->name,
                    'Date hired' => $employee->date_hired?->toFormattedDateString(),
                    'TIN' => $mask($employee->tin_number),
                    'SSS / GSIS' => $mask($employee->sss_number ?: $employee->gsis_number),
                    'PhilHealth' => $mask($employee->philhealth_number),
                    'Pag-IBIG' => $mask($employee->hdmf_number),
                ] as $label => $value)
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-slate-500 dark:text-slate-400">{{ $label }}</dt>
                        <dd class="max-w-[60%] break-words text-right font-medium text-navy-900 dark:text-white">{{ $value ?: '—' }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    </div>
</div>
