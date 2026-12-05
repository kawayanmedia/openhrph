<div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-navy-900 dark:text-white">Certificate Requests</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Approve or reject employee requests for certificates of employment and compensation.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <label for="status-filter" class="text-sm text-slate-500 dark:text-slate-400">Show</label>
            <select id="status-filter" wire:model.live="statusFilter"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-navy-700 dark:bg-navy-950 dark:text-white">
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
                <option value="all">All</option>
            </select>
        </div>
    </div>

    @if (session('admin.saved'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">
            {{ session('admin.saved') }}
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-3 lg:col-span-2">
            @forelse ($requests as $request)
                @php
                    $badge = match ($request->status) {
                        \App\Models\EmploymentCertificateRequest::STATUS_APPROVED => 'bg-teal-50 text-teal-700 dark:bg-teal-500/10 dark:text-teal-300',
                        \App\Models\EmploymentCertificateRequest::STATUS_REJECTED => 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300',
                        default => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300',
                    };
                @endphp

                <button type="button"
                        wire:key="request-{{ $request->getKey() }}"
                        wire:click="select({{ $request->getKey() }})"
                        class="block w-full rounded-xl border bg-white p-4 text-left transition hover:border-teal-400 dark:bg-navy-900 {{ $activeRequestId === $request->getKey() ? 'border-teal-500 ring-1 ring-teal-500' : 'border-slate-200 dark:border-navy-700' }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-semibold text-navy-900 dark:text-white">
                            {{ trim(($request->employee?->first_name ?? '').' '.($request->employee?->last_name ?? '')) ?: 'Employee' }}
                        </p>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide {{ $badge }}">{{ $request->statusLabel() }}</span>
                    </div>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $request->typeLabel() }}</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        {{ $request->employee?->employee_number }} · {{ $request->employee?->department?->name ?? $request->employee?->office?->name ?? 'Unassigned' }}
                        · requested {{ $request->created_at?->diffForHumans() }}
                    </p>
                    <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Purpose: {{ $request->purpose }}</p>
                </button>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500 dark:border-navy-700 dark:text-slate-400">
                    No certificate requests match this filter.
                </div>
            @endforelse
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-navy-700 dark:bg-navy-900">
            @if ($activeRequest)
                <h2 class="text-base font-semibold text-navy-900 dark:text-white">Decision</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    {{ $activeRequest->typeLabel() }} for {{ trim(($activeRequest->employee?->first_name ?? '').' '.($activeRequest->employee?->last_name ?? '')) }}
                </p>
                <dl class="mt-3 space-y-2 text-xs text-slate-500 dark:text-slate-400">
                    <div class="flex justify-between gap-2"><dt>Requested by</dt><dd class="font-medium text-navy-900 dark:text-white">{{ $activeRequest->requestedBy?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt>Requested</dt><dd class="font-medium text-navy-900 dark:text-white">{{ $activeRequest->created_at?->toFormattedDateString() ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt>Purpose</dt><dd class="max-w-[65%] text-right font-medium text-navy-900 dark:text-white">{{ $activeRequest->purpose }}</dd></div>
                </dl>

                @error('status')
                    <p class="mt-2 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror

                @if ($activeRequest->status === \App\Models\EmploymentCertificateRequest::STATUS_PENDING)
                    <label for="notes" class="mt-4 block text-sm font-medium text-slate-700 dark:text-slate-200">Internal notes</label>
                    <textarea id="notes" rows="2" wire:model="notes"
                              class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-navy-700 dark:bg-navy-950 dark:text-white"
                              placeholder="Optional notes"></textarea>

                    <button type="button" wire:click="approve" class="ui-btn-primary mt-3 w-full">Approve and issue</button>

                    <label for="rejection-reason" class="mt-4 block text-sm font-medium text-slate-700 dark:text-slate-200">Rejection reason</label>
                    <textarea id="rejection-reason" rows="2" wire:model="rejectionReason"
                              class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-navy-700 dark:bg-navy-950 dark:text-white"
                              placeholder="Required when rejecting"></textarea>
                    @error('rejectionReason')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror

                    <button type="button" wire:click="reject" class="ui-btn-secondary mt-3 w-full">Reject request</button>
                @else
                    <div class="mt-4 rounded-lg bg-slate-50 p-3 text-xs text-slate-600 dark:bg-navy-950 dark:text-slate-300">
                        <p>Status: <span class="font-semibold">{{ $activeRequest->statusLabel() }}</span></p>
                        @if ($activeRequest->certificate_number)
                            <p class="mt-1">Certificate: {{ $activeRequest->certificate_number }}</p>
                            <p>Issued: {{ $activeRequest->issued_at?->toFormattedDateString() }}</p>
                        @endif
                        @if ($activeRequest->rejection_reason)
                            <p class="mt-1">Reason: {{ $activeRequest->rejection_reason }}</p>
                        @endif
                        <p class="mt-1">Decided by: {{ $activeRequest->decidedBy?->name ?? '—' }}</p>
                    </div>
                @endif

                <button type="button" wire:click="clearSelection" class="mt-3 text-xs text-slate-500 hover:underline dark:text-slate-400">Close</button>
            @else
                <p class="text-sm text-slate-500 dark:text-slate-400">Select a request to review it.</p>
            @endif
        </div>
    </div>
</div>
