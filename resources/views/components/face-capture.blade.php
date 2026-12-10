@props([
    'mode' => 'punch',
    'challengeUrl',
    'submitUrl',
    'purpose' => null,
    'enabled' => true,
    'autoStart' => false,
    'autoRestart' => false,
])

<div
    x-data="faceCapture({
        mode: @js($mode),
        challengeUrl: @js($challengeUrl),
        submitUrl: @js($submitUrl),
        purpose: @js($purpose),
        enabled: @js((bool) $enabled),
        autoStart: @js((bool) $autoStart),
        autoRestart: @js((bool) $autoRestart),
        csrf: @js(csrf_token()),
    })"
    x-on:face-capture-stop.window="stop()"
    {{ $attributes->merge(['class' => 'space-y-4']) }}
>
    <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-navy-950 shadow-inner dark:border-navy-700">
        <div class="aspect-[4/3] w-full">
            <video
                x-ref="video"
                x-show="cameraOn"
                autoplay
                playsinline
                muted
                class="h-full w-full scale-x-[-1] object-cover"
            ></video>

            <div x-show="! cameraOn" class="flex h-full w-full flex-col items-center justify-center gap-3 px-6 text-center">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-white/10 text-teal-300">
                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
                    </svg>
                </span>
                <p class="text-sm font-medium text-slate-200">
                    @if ($enabled)
                        Camera is off
                    @else
                        Face recognition is not enabled
                    @endif
                </p>
                <p class="max-w-xs text-xs text-slate-400">
                    @if ($enabled)
                        Start the camera when you are ready. The camera only captures during the check.
                    @else
                        Ask an administrator to configure Face Recognition in Settings.
                    @endif
                </p>
            </div>
        </div>

        <div x-show="state === 'starting'" x-cloak class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-navy-950/80 px-6 text-center">
            <span class="h-8 w-8 animate-spin rounded-full border-2 border-teal-300 border-t-transparent"></span>
            <p class="text-sm font-medium text-slate-100">Starting the camera…</p>
        </div>

        <div x-show="state === 'challenge' || state === 'submitting'" x-cloak class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-navy-950/95 to-transparent px-6 pb-6 pt-16">
            <p class="text-base font-semibold text-white" x-text="prompt"></p>
            <div class="mt-3 flex items-center gap-3">
                <span class="h-5 w-5 shrink-0 animate-spin rounded-full border-2 border-teal-300 border-t-transparent" x-show="state === 'submitting'"></span>
                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-white/15">
                    <div class="h-full rounded-full bg-teal-400 transition-all duration-300"
                         :style="'width: ' + (actions.length ? Math.round(((actionIndex + 1) / actions.length) * 100) : 15) + '%'"></div>
                </div>
            </div>
        </div>

        <div x-show="state === 'success'" x-cloak class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-emerald-600/95 px-6 text-center text-white">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-white/20">
                <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
            </span>
            <p class="text-lg font-semibold" x-text="employee?.name || 'Recorded'"></p>
            <p class="text-sm text-emerald-50" x-text="message"></p>
            <p class="text-xs text-emerald-100/90" x-show="punch" x-text="punch ? (punch.date + ' · ' + punch.time) : ''"></p>
        </div>

        <div x-show="state === 'error'" x-cloak class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-rose-700/95 px-6 text-center text-white">
            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-white/20">
                <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4.5m0 3h.008v.008H12v-.008ZM10.29 3.86 1.82 18a1.5 1.5 0 0 0 1.29 2.25h17.78a1.5 1.5 0 0 0 1.29-2.25L13.71 3.86a1.5 1.5 0 0 0-2.58 0Z" />
                </svg>
            </span>
            <p class="text-sm font-medium" x-text="error"></p>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-center gap-3">
        <button
            type="button"
            x-show="state === 'idle'"
            @click="start()"
            @disabled(! $enabled)
            class="ui-btn-primary disabled:cursor-not-allowed disabled:bg-slate-300"
        >
            Start camera
        </button>

        <button
            type="button"
            x-show="state === 'ready'"
            @click="begin()"
            class="ui-btn-primary"
        >
            Start check
        </button>

        <button
            type="button"
            x-show="state === 'error'"
            @click="retry()"
            class="ui-btn-primary"
        >
            Try again
        </button>

        <button
            type="button"
            x-show="state === 'success' && ! autoRestart"
            @click="begin()"
            class="ui-btn-secondary"
        >
            Scan again
        </button>

        <button
            type="button"
            x-show="cameraOn"
            @click="stop()"
            class="ui-btn-secondary"
        >
            Stop camera
        </button>
    </div>

    <p class="text-center text-xs text-slate-500 dark:text-slate-400">
        The camera needs HTTPS or localhost. Photos are checked immediately and are not kept.
    </p>
</div>
