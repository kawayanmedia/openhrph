<?php

namespace App\Livewire\Admin\Fields;

/**
 * Visual (React Flow) editor for a workflow definition's JSON configuration.
 */
class WorkflowDesigner extends Field
{
    public string $component = 'workflow-designer';

    /** @var callable|null */
    public $assigneeOptionsCallback = null;

    /**
     * Provide the assignee choices lazily so index pages don't query for them.
     */
    public function assigneeOptions(callable $callback): static
    {
        $this->assigneeOptionsCallback = $callback;

        return $this;
    }

    /**
     * @return array<string, array<int, array{value: int|string, label: string}>>
     */
    public function resolveAssigneeOptions(): array
    {
        return $this->assigneeOptionsCallback ? (array) call_user_func($this->assigneeOptionsCallback) : [];
    }
}
