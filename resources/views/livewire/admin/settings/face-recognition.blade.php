<div class="space-y-6">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-teal-600 dark:text-teal-400">Time and attendance</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-navy-900 dark:text-white">Face Recognition</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Connect this company's face provider. Credentials are encrypted and are only used for this company.
            </p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.face-kiosk') }}" class="ui-btn-secondary">Face Kiosk</a>
            <a href="{{ route('admin.face-enrollments') }}" class="ui-btn-secondary">Face Enrollments</a>
        </div>
    </div>

    @if ($connection_message)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">{{ $connection_message }}</div>
    @endif

    @if ($connection_error)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200">{{ $connection_error }}</div>
    @endif

    <form wire:submit="save" class="grid gap-6 lg:grid-cols-3">
        <div class="ui-card space-y-5 p-5 lg:col-span-2">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-navy-900 dark:text-white">Feature</h2>
                    <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">Enable face check-in for this company.</p>
                </div>
                <label class="inline-flex cursor-pointer items-center gap-2">
                    <input type="checkbox" wire:model="enabled" class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200">Enabled</span>
                </label>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="driver" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Driver</label>
                    <select id="driver" wire:model.live="driver" class="ui-input mt-1">
                        @foreach ($drivers as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('driver') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="region" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Provider region</label>
                    <input id="region" type="text" wire:model="region" maxlength="64" placeholder="ap-southeast-1" class="ui-input mt-1">
                    @error('region') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="border-t border-slate-200 pt-5 dark:border-navy-800">
                <h2 class="text-base font-semibold text-navy-900 dark:text-white">Credentials</h2>
                <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                    Enter the company's own provider keys. Leave a secret blank to keep the saved value.
                </p>

                @if ($envCredentials)
                    <p class="mt-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600 dark:bg-navy-800/60 dark:text-slate-300">
                        This installation also has fallback credentials in the server environment. Company credentials take precedence.
                    </p>
                @endif

                @if ($driver === 'rekognition')
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="access_key_id" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Access key ID</label>
                            <input id="access_key_id" type="text" wire:model="access_key_id" maxlength="255"
                                   placeholder="{{ $has_stored_credentials ? 'Saved — leave blank to keep' : 'AKIA…' }}"
                                   autocomplete="off" class="ui-input mt-1">
                            @error('access_key_id') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="secret_access_key" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Secret access key</label>
                            <input id="secret_access_key" type="password" wire:model="secret_access_key" maxlength="1024"
                                   placeholder="{{ $has_stored_credentials ? 'Saved — leave blank to keep' : 'Secret key' }}"
                                   autocomplete="new-password" class="ui-input mt-1">
                            @error('secret_access_key') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mt-4">
                        <label for="session_token" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Session token (optional)</label>
                        <input id="session_token" type="password" wire:model="session_token" maxlength="4096"
                               placeholder="{{ $has_stored_credentials ? 'Saved — leave blank to keep' : 'Only for temporary credentials' }}"
                               autocomplete="off" class="ui-input mt-1">
                        @error('session_token') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                @else
                    <div class="mt-4">
                        <label for="credentials_json" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Driver credentials (JSON)</label>
                        <textarea id="credentials_json" wire:model="credentials_json" rows="4"
                                  placeholder="{{ $has_stored_credentials ? 'Saved — leave blank to keep' : '{"api_key": "…"}' }}"
                                  class="ui-input mt-1 font-mono text-xs"></textarea>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Stored encrypted and passed to the driver as its credentials array. Leave blank to keep the saved value.</p>
                        @error('credentials_json') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div class="mt-4 space-y-2">
                    <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-200">
                        <input type="checkbox" wire:model="use_default_credentials" class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                        Use the server's default credential chain (IAM role / environment)
                    </label>
                    <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-200">
                        <input type="checkbox" wire:model="clear_credentials" class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                        Remove the saved credentials
                    </label>
                </div>
            </div>

            <div class="border-t border-slate-200 pt-5 dark:border-navy-800">
                <h2 class="text-base font-semibold text-navy-900 dark:text-white">Matching</h2>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="collection_prefix" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Collection prefix</label>
                        <input id="collection_prefix" type="text" wire:model="collection_prefix" maxlength="40" class="ui-input mt-1">
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Collection: <span class="font-mono">{{ $collectionPreview }}</span></p>
                        @error('collection_prefix') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="match_threshold" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Match threshold</label>
                        <input id="match_threshold" type="number" min="50" max="100" wire:model="match_threshold" class="ui-input mt-1">
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Higher is stricter (recommended 90).</p>
                        @error('match_threshold') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                </div>

                <label class="mt-4 flex items-center gap-2 text-sm text-slate-700 dark:text-slate-200">
                    <input type="checkbox" wire:model="liveness_enabled" class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                    Require challenge-response (blink / turn head) before a punch
                </label>
            </div>

            <div class="border-t border-slate-200 pt-5 dark:border-navy-800">
                <label for="options" class="block text-sm font-medium text-slate-700 dark:text-slate-200">Driver options (JSON, optional)</label>
                <textarea id="options" wire:model="options" rows="4" placeholder='{"endpoint": "https://…"}'
                          class="ui-input mt-1 font-mono text-xs"></textarea>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">For non-AWS drivers or compatible endpoints. Do not put secrets here.</p>
                @error('options') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <div class="flex flex-wrap items-center gap-3 border-t border-slate-200 pt-5 dark:border-navy-800">
                <button type="submit" class="ui-btn-primary" wire:loading.attr="disabled">Save settings</button>
                <button type="button" wire:click="testConnection" class="ui-btn-secondary" wire:loading.attr="disabled">Save &amp; test connection</button>
                <span wire:loading class="text-xs text-slate-500 dark:text-slate-400">Working…</span>
            </div>
        </div>

        <aside class="space-y-4">
            <div class="ui-card p-5 text-sm text-slate-600 dark:text-slate-300">
                <h2 class="text-base font-semibold text-navy-900 dark:text-white">What gets stored</h2>
                <ul class="mt-3 list-disc space-y-2 pl-5">
                    <li>Provider credentials, encrypted with the application key.</li>
                    <li>Face templates in the company's provider collection.</li>
                    <li>Enrolment status and audit events.</li>
                </ul>
                <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">Captured images are not retained after the check.</p>
            </div>

            <div class="ui-card p-5 text-sm text-slate-600 dark:text-slate-300">
                <h2 class="text-base font-semibold text-navy-900 dark:text-white">Permissions</h2>
                <p class="mt-2">The provider needs permission to create collections, index and search faces, detect faces and delete faces.</p>
            </div>
        </aside>
    </form>
</div>
