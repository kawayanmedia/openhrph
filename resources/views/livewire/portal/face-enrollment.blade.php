<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-navy-900 dark:text-white">My Face ID</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Use your face to record time in and time out at the office kiosk or from this portal.
            </p>
        </div>

        <span class="inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-semibold
            {{ $profile?->isApproved()
                ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300'
                : ($profile?->isPending()
                    ? 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300'
                    : 'bg-slate-100 text-slate-700 dark:bg-navy-800 dark:text-slate-300') }}">
            {{ $profile?->statusLabel() ?? 'Not enrolled' }}
        </span>
    </div>

    @if (! $enabled)
        <div class="ui-card border-amber-200 bg-amber-50 p-5 text-sm text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            <p class="font-semibold">Face ID is not enabled for your company.</p>
            <p class="mt-1">You can continue to use the manual Time In and Time Out buttons on your timesheet.</p>
        </div>
    @elseif ($profile?->isApproved())
        <div class="grid gap-6 lg:grid-cols-3">
            <section class="ui-card p-5 sm:p-6 lg:col-span-2">
                <h2 class="text-lg font-semibold text-navy-900 dark:text-white">Your Face ID is active</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Approved {{ $profile->approved_at?->format('M d, Y') ?? 'by HR' }}. Keep your face clearly visible at the kiosk.
                </p>

                <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Status</dt>
                        <dd class="mt-1 text-slate-700 dark:text-slate-200">Active</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Last matched</dt>
                        <dd class="mt-1 text-slate-700 dark:text-slate-200">{{ $profile->last_matched_at?->diffForHumans() ?? 'Not yet used' }}</dd>
                    </div>
                </dl>

                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('portal.timesheet') }}" class="ui-btn-primary">Go to my timesheet</a>
                </div>

                <p class="mt-4 text-xs text-slate-500 dark:text-slate-400">
                    Need to update your photo or lost access? Ask HR to remove your Face ID, then enrol again here.
                </p>
            </section>

            <aside class="ui-card p-5 text-sm text-slate-600 dark:text-slate-300">
                <h2 class="text-base font-semibold text-navy-900 dark:text-white">Tips</h2>
                <ul class="mt-3 list-disc space-y-2 pl-5">
                    <li>Face the camera with your whole face visible.</li>
                    <li>Use a well-lit area.</li>
                    <li>Only one person should be in the frame.</li>
                </ul>
            </aside>
        </div>
    @elseif ($profile?->isPending())
        <div class="ui-card p-5 sm:p-6">
            <h2 class="text-lg font-semibold text-navy-900 dark:text-white">Waiting for HR approval</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                Your Face ID was submitted {{ $profile->submitted_at?->diffForHumans() ?? 'recently' }}.
                Face punches become available once HR approves it.
            </p>
            <a href="{{ route('portal.timesheet') }}" class="ui-btn-secondary mt-4">Back to my timesheet</a>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            <section class="ui-card p-5 sm:p-6 lg:col-span-2">
                <h2 class="text-lg font-semibold text-navy-900 dark:text-white">
                    {{ $profile?->isRejected() ? 'Try your Face ID again' : 'Enrol your Face ID' }}
                </h2>

                @if ($profile?->isRejected())
                    <p class="mt-1 text-sm text-rose-700 dark:text-rose-300">
                        Your last submission was rejected: {{ $profile->rejection_reason ?: 'No reason recorded.' }}
                    </p>
                @else
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Capture your face once. HR will review it before it can be used for attendance.
                    </p>
                @endif

                <div class="mt-5" x-data x-on:face-capture-success.window="$wire.$refresh()">
                    <x-face-capture
                        mode="enroll"
                        purpose="enroll"
                        :challenge-url="route('portal.face.challenge')"
                        :submit-url="route('portal.face.enroll')"
                        :enabled="$enabled"
                    />
                </div>
            </section>

            <aside class="space-y-4">
                <div class="ui-card p-5 text-sm text-slate-600 dark:text-slate-300">
                    <h2 class="text-base font-semibold text-navy-900 dark:text-white">Before you start</h2>
                    <ul class="mt-3 list-disc space-y-2 pl-5">
                        <li>Use a well-lit room and look straight at the camera.</li>
                        <li>Make sure only your face is in the frame.</li>
                        <li>Remove sunglasses and face coverings.</li>
                    </ul>
                </div>
                <div class="ui-card p-5 text-sm text-slate-600 dark:text-slate-300">
                    <h2 class="text-base font-semibold text-navy-900 dark:text-white">Privacy</h2>
                    <p class="mt-2">Only the face template is stored for matching. Captured photos are not kept after the check.</p>
                </div>
            </aside>
        </div>
    @endif
</div>
