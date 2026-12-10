<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('admin.resource.detail', ['resource' => 'employee', 'resourceId' => $employee->getKey()]) }}"
               class="text-xs font-medium text-teal-700 hover:underline dark:text-teal-300">← Back to employee</a>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-navy-900 dark:text-white">Face ID</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ $employee->fullname }} · {{ $employee->employee_number ?? 'No employee number' }}
            </p>
        </div>

        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold
            {{ $profile?->isApproved()
                ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300'
                : ($profile?->isPending()
                    ? 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300'
                    : 'bg-slate-100 text-slate-700 dark:bg-navy-800 dark:text-slate-300') }}">
            {{ $profile?->statusLabel() ?? 'Not enrolled' }}
        </span>
    </div>

    @if ($message)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">{{ $message }}</div>
    @endif

    @if ($error)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200">{{ $error }}</div>
    @endif

    @if (! $enabled)
        <div class="ui-card border-amber-200 bg-amber-50 p-5 text-sm text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            <p class="font-semibold">Face recognition is not enabled for this company.</p>
            <a href="{{ route('admin.settings.face') }}" class="mt-2 inline-flex font-semibold underline">Open Face Recognition settings</a>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="ui-card p-5 lg:col-span-2">
                @if ($profile?->isApproved())
                    <h2 class="text-base font-semibold text-navy-900 dark:text-white">Face ID active</h2>
                    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Enrolled</dt>
                            <dd class="mt-1 text-slate-700 dark:text-slate-200">{{ $profile->approved_at?->format('M d, Y h:i A') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Approved by</dt>
                            <dd class="mt-1 text-slate-700 dark:text-slate-200">{{ $profile->approvedBy?->name ?? 'Administrator' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Last matched</dt>
                            <dd class="mt-1 text-slate-700 dark:text-slate-200">{{ $profile->last_matched_at?->diffForHumans() ?? 'Never' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Provider face</dt>
                            <dd class="mt-1 font-mono text-xs text-slate-500 dark:text-slate-400">{{ \Illuminate\Support\Str::limit((string) $profile->face_id, 14) }}</dd>
                        </div>
                    </dl>

                    <p class="mt-5 text-sm text-slate-500 dark:text-slate-400">
                        Replacing the Face ID deletes the previous provider face first. Removing it stops face punches immediately.
                    </p>

                    <div class="mt-4 flex flex-wrap gap-3">
                        <button type="button"
                                wire:click="removeFace"
                                wire:confirm="Remove this employee's Face ID? They will need to enrol again."
                                class="ui-btn-danger">
                            Remove Face ID
                        </button>
                    </div>

                    <div class="mt-6 border-t border-slate-200 pt-6 dark:border-navy-800">
                        <h3 class="text-sm font-semibold text-navy-900 dark:text-white">Replace Face ID</h3>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Capture a new face to replace the current one.</p>
                        @include('livewire.admin.attendance.partials.face-enroll-capture', ['employee' => $employee, 'enabled' => $enabled])
                    </div>
                @elseif ($profile?->isPending())
                    <h2 class="text-base font-semibold text-navy-900 dark:text-white">Awaiting approval</h2>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                        The employee submitted a Face ID on {{ $profile->submitted_at?->format('M d, Y h:i A') ?? '—' }}.
                        Approve it from the Face Enrollments queue, or replace it below.
                    </p>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <a href="{{ route('admin.face-enrollments') }}" class="ui-btn-secondary">Open Face Enrollments</a>
                    </div>
                    <div class="mt-6 border-t border-slate-200 pt-6 dark:border-navy-800">
                        <h3 class="text-sm font-semibold text-navy-900 dark:text-white">Enrol directly instead</h3>
                        @include('livewire.admin.attendance.partials.face-enroll-capture', ['employee' => $employee, 'enabled' => $enabled])
                    </div>
                @else
                    <h2 class="text-base font-semibold text-navy-900 dark:text-white">Enrol this employee</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        @if ($profile?->isRejected() ?? false)
                            The last submission was rejected: {{ $profile->rejection_reason ?: 'No reason recorded.' }}
                        @else
                            Capture the employee's face. Administrator enrolments are approved immediately.
                        @endif
                    </p>
                    <div class="mt-5">
                        @include('livewire.admin.attendance.partials.face-enroll-capture', ['employee' => $employee, 'enabled' => $enabled])
                    </div>
                @endif
            </div>

            <aside class="space-y-4">
                <div class="ui-card p-5 text-sm text-slate-600 dark:text-slate-300">
                    <h2 class="text-base font-semibold text-navy-900 dark:text-white">Before you capture</h2>
                    <ul class="mt-3 list-disc space-y-2 pl-5">
                        <li>Use a well-lit room and face the camera.</li>
                        <li>Only one person should be in the frame.</li>
                        <li>Remove sunglasses and face coverings.</li>
                        <li>The browser must run on HTTPS or localhost.</li>
                    </ul>
                </div>
                <div class="ui-card p-5 text-sm text-slate-600 dark:text-slate-300">
                    <h2 class="text-base font-semibold text-navy-900 dark:text-white">Privacy</h2>
                    <p class="mt-2">Only the provider's face template is stored. Captured images are checked immediately and are not retained.</p>
                </div>
            </aside>
        </div>
    @endif
</div>
