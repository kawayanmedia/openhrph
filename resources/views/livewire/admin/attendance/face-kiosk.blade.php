<div class="space-y-6">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-teal-600 dark:text-teal-400">Time and attendance</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-navy-900 dark:text-white">Face kiosk</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                {{ $companyName }} · Employees look at the camera to record their next time in or time out.
            </p>
        </div>

        <div class="text-right" x-data="{ now: new Date() }" x-init="setInterval(() => now = new Date(), 1000)">
            <p class="text-2xl font-semibold tabular-nums text-navy-900 dark:text-white" x-text="now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })"></p>
            <p class="text-xs text-slate-500 dark:text-slate-400" x-text="now.toLocaleDateString([], { weekday: 'long', month: 'long', day: 'numeric' })"></p>
        </div>
    </div>

    @if (! $enabled)
        <div class="ui-card border-amber-200 bg-amber-50 p-5 text-sm text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            <p class="font-semibold">Face recognition is not enabled for this company.</p>
            <p class="mt-1">An administrator can add the company's provider credentials and turn the feature on.</p>
            <a href="{{ route('admin.settings.face') }}" class="mt-3 inline-flex font-semibold underline">Open Face Recognition settings</a>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <div class="ui-card p-4 sm:p-6">
                    <x-face-capture
                        mode="kiosk"
                        :challenge-url="route('admin.face-kiosk.challenge')"
                        :submit-url="route('admin.face-kiosk.scan')"
                        :enabled="$enabled"
                        :auto-start="true"
                        :auto-restart="true"
                    />
                </div>
            </div>

            <aside class="space-y-4">
                <div class="ui-card p-5 text-sm text-slate-600 dark:text-slate-300">
                    <h2 class="text-base font-semibold text-navy-900 dark:text-white">How it works</h2>
                    <ol class="mt-3 list-decimal space-y-2 pl-5">
                        <li>The employee stands in front of the camera.</li>
                        <li>Follow the prompt to blink or turn their head.</li>
                        <li>The system matches their Face ID and records the next punch.</li>
                    </ol>
                    <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">
                        Only one person should be in the frame. If a face is not recognised, use the employee portal timesheet or ask HR to update the Face ID.
                    </p>
                </div>

                <div class="ui-card p-5 text-sm text-slate-600 dark:text-slate-300">
                    <h2 class="text-base font-semibold text-navy-900 dark:text-white">Manage Face IDs</h2>
                    <p class="mt-2">Enrol an employee from their record, or approve self-enrolments.</p>
                    <div class="mt-3 flex flex-wrap gap-3">
                        <a href="{{ route('admin.face-enrollments') }}" class="ui-btn-secondary">Face Enrollments</a>
                        <a href="{{ route('admin.settings.face') }}" class="ui-btn-secondary">Settings</a>
                    </div>
                </div>
            </aside>
        </div>
    @endif
</div>
