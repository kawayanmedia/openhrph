<div class="space-y-6">
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="ui-card p-5 sm:p-6">
            <h2 class="text-lg font-semibold text-navy-900 dark:text-white">Request a certificate</h2>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">Requests are reviewed by HR. You can download the certificate once approved.</p>

            <form wire:submit="submit" class="mt-4 space-y-4">
                <div>
                    <label for="type" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Certificate</label>
                    <select id="type" wire:model="type"
                            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500 dark:border-navy-700 dark:bg-navy-950 dark:text-white">
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('type') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="purpose" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Purpose</label>
                    <textarea id="purpose" rows="3" wire:model="purpose" maxlength="500"
                              class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500 dark:border-navy-700 dark:bg-navy-950 dark:text-white"
                              placeholder="e.g. Bank loan application"></textarea>
                    @error('purpose') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="ui-btn-primary" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="submit">Submit request</span>
                    <span wire:loading wire:target="submit">Submitting…</span>
                </button>
            </form>
        </section>

        <section class="ui-card p-5 sm:p-6 lg:col-span-2">
            <h2 class="text-lg font-semibold text-navy-900 dark:text-white">Certificate requests</h2>

            @if ($requests->isEmpty())
                <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">You have not requested a certificate yet.</p>
            @else
                <ul class="mt-4 divide-y divide-slate-100 dark:divide-navy-800">
                    @foreach ($requests as $request)
                        @php
                            $badge = match ($request->status) {
                                \App\Models\EmploymentCertificateRequest::STATUS_APPROVED => 'bg-teal-50 text-teal-700 dark:bg-teal-500/10 dark:text-teal-300',
                                \App\Models\EmploymentCertificateRequest::STATUS_REJECTED => 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300',
                                default => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300',
                            };
                        @endphp
                        <li wire:key="certificate-request-{{ $request->getKey() }}" class="py-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-sm font-semibold text-navy-900 dark:text-white">{{ $request->typeLabel() }}</p>
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide {{ $badge }}">{{ $request->statusLabel() }}</span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Purpose: {{ $request->purpose }}</p>
                                    <p class="mt-1 text-xs text-slate-400">Requested {{ $request->created_at?->diffForHumans() }}</p>
                                    @if ($request->status === \App\Models\EmploymentCertificateRequest::STATUS_REJECTED && $request->rejection_reason)
                                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">Reason: {{ $request->rejection_reason }}</p>
                                    @endif
                                    @if ($request->isApproved())
                                        <p class="mt-1 text-xs text-teal-700 dark:text-teal-300">
                                            Certificate {{ $request->certificate_number }} issued {{ $request->issued_at?->toFormattedDateString() }}
                                        </p>
                                    @endif
                                </div>

                                @if ($request->isApproved())
                                    <a href="{{ route('portal.certificates.download', $request) }}" class="ui-btn-primary shrink-0 text-xs">Download PDF</a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
