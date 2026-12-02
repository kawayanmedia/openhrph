@php
    $name = $prefix ?? 'form';
    $fieldId = \Illuminate\Support\Str::slug($name . '-' . ($field->attribute ?? $field->name));
    $errorKey = $name . '.' . $field->attribute;
    $describedBy = trim(($field->help ? $fieldId . '-help' : '') . ' ' . ($errors->has($errorKey) ? $fieldId . '-error' : ''));
@endphp

<x-admin.field :label="$field->name" :help="$field->help" :error="$errorKey" :id="$fieldId" :required="$field->isRequired()">
    <div id="{{ $fieldId }}"
         wire:ignore
         role="group"
         aria-label="{{ $field->name }}"
         @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
         x-data="workflowDesigner({ model: @js($name . '.' . $field->attribute), options: @js($field->resolveAssigneeOptions()) })">
        <div x-ref="canvas">
        <div class="flex h-40 items-center justify-center rounded-xl border border-dashed border-slate-300 text-sm text-slate-500 dark:border-navy-700 dark:text-slate-400">Loading workflow designer…</div>
    </div>
    </div>
</x-admin.field>
