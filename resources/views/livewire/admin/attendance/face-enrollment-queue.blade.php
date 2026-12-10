<div class="space-y-6">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-teal-600 dark:text-teal-400">Time and attendance</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-navy-900 dark:text-white">Face Enrollments</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Approve employee self-enrolments or revoke an active Face ID.</p>
        </div>
        <a href="{{ route('admin.face-kiosk') }}" class="ui-btn-secondary">Open Face Kiosk</a>
    </div>

    @if ($message)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">{{ $message }}</div>
    @endif

    @if ($error)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200">{{ $error }}</div>
    @endif

    <div class="ui-card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4 dark:border-navy-800">
            <h2 class="text-base font-semibold text-navy-900 dark:text-white">Pending approval</h2>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Self-enrolments are not used for punches until they are approved.</p>
        </div>

        @if ($pending->isEmpty())
            <p class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">No Face ID requests are waiting for approval.</p>
        @else
            <div class="divide-y divide-slate-200 dark:divide-navy-800">
                @foreach ($pending as $profile)
                    <div class="flex flex-col gap-4 px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex items-center gap-4">
                            <img src="{{ route('admin.face-enrollments.photo', ['profile' => $profile]) }}"
                                 alt="Pending Face ID for {{ $profile->employee?->fullname }}"
                                 class="h-16 w-16 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-navy-700">

                            <div>
                                <p class="text-sm font-semibold text-navy-900 dark:text-white">{{ $profile->employee?->fullname ?? 'Unknown employee' }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ $profile->employee?->employee_number ?? 'No employee number' }} ·
                                    Submitted {{ $profile->submitted_at?->diffForHumans() ?? '—' }}
                                </p>
                                @if ($profile->employee?->office)
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $profile->employee->office->name }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                            <input type="text"
                                   wire:model="reason"
                                   maxlength="255"
                                   placeholder="Reason (required to reject)"
                                   class="ui-input w-full sm:w-64">

                            <div class="flex gap-2">
                                <button type="button"
                                        wire:click="approve({{ $profile->getKey() }})"
                                        wire:loading.attr="disabled"
                                        class="ui-btn-primary">
                                    Approve
                                </button>
                                <button type="button"
                                        wire:click="reject({{ $profile->getKey() }})"
                                        wire:loading.attr="disabled"
                                        class="ui-btn-secondary">
                                    Reject
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="ui-card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4 dark:border-navy-800">
            <h2 class="text-base font-semibold text-navy-900 dark:text-white">Active Face IDs</h2>
        </div>

        @if ($approved->isEmpty())
            <p class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">No employees have an active Face ID yet.</p>
        @else
            <div class="divide-y divide-slate-200 dark:divide-navy-800">
                @foreach ($approved as $profile)
                    <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm font-semibold text-navy-900 dark:text-white">{{ $profile->employee?->fullname ?? 'Unknown employee' }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $profile->employee?->employee_number ?? 'No employee number' }} ·
                                Approved {{ $profile->approved_at?->format('M d, Y') ?? '—' }}
                                @if ($profile->approvedBy) by {{ $profile->approvedBy->name }} @endif
                                · Last matched {{ $profile->last_matched_at?->diffForHumans() ?? 'never' }}
                            </p>
                        </div>

                        <div class="flex gap-3">
                            @if ($profile->employee)
                                <a href="{{ route('admin.employee.face', ['employee' => $profile->employee]) }}" class="ui-btn-secondary">Manage</a>
                            @endif
                            <button type="button"
                                    wire:click="remove({{ $profile->getKey() }})"
                                    wire:confirm="Revoke this Face ID? The employee will need to enrol again."
                                    class="ui-btn-danger">
                                Revoke
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
