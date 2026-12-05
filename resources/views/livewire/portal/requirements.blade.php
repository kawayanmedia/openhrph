<div class="space-y-6">
    <section class="ui-card p-5 sm:p-6">
        <h2 class="text-lg font-semibold text-navy-900 dark:text-white">Employee requirements</h2>
        <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
            Upload the documents your sector requires. Re-uploading a document keeps the previous file as an older version.
        </p>

        @if ($requirements === [])
            <p class="mt-4 text-sm text-slate-500 dark:text-slate-400">No requirement checklist is configured.</p>
        @else
            <ul class="mt-5 space-y-4">
                @foreach ($requirements as $requirement)
                    @php
                        $code = (string) $requirement['code'];
                        $document = $documents->get($code);
                        $latest = $document?->versions?->first();
                    @endphp

                    <li wire:key="requirement-{{ $code }}" class="rounded-xl border border-slate-200 p-4 dark:border-navy-800">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-navy-900 dark:text-white">{{ $requirement['name'] ?? $code }}</p>
                                    @if ($requirement['required'] ?? false)
                                        <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">Required</span>
                                    @endif
                                    @if ($document)
                                        <span class="rounded-full bg-teal-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-teal-700 dark:bg-teal-500/10 dark:text-teal-300">Uploaded</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                    @if ($latest)
                                        Latest file: {{ $latest->file_name }} · {{ $latest->created_at?->toFormattedDateString() }}
                                    @else
                                        No file uploaded yet.
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-col gap-2 sm:w-72">
                                <input type="file" wire:model="uploads.{{ $code }}" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs text-slate-700 file:mr-2 file:rounded-md file:border-0 file:bg-slate-100 file:px-2 file:py-1 file:text-xs file:font-medium dark:border-navy-700 dark:bg-navy-950 dark:text-slate-200 dark:file:bg-navy-800">
                                @error('uploads.'.$code)
                                    <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                                <button type="button" wire:click="upload('{{ $code }}')" wire:loading.attr="disabled"
                                        class="ui-btn-secondary text-xs">
                                    <span wire:loading.remove wire:target="upload('{{ $code }}')">{{ $document ? 'Replace file' : 'Upload file' }}</span>
                                    <span wire:loading wire:target="upload('{{ $code }}')">Uploading…</span>
                                </button>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
