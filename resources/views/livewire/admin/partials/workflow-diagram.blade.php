{{--
    Read-only React Flow diagram of a workflow definition.
    Expects: $configuration (array|null)
--}}
<div wire:ignore x-data="workflowDesigner({ configuration: @js($configuration), readOnly: true })">
    <div x-ref="canvas">
        <div class="flex h-40 items-center justify-center rounded-xl border border-dashed border-slate-300 text-sm text-slate-500 dark:border-navy-700 dark:text-slate-400">Loading diagram…</div>
    </div>
</div>
