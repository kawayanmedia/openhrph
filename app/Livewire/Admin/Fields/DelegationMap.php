<?php

namespace App\Livewire\Admin\Fields;

use App\Models\WorkflowDelegation;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only React Flow map of a delegation and the delegations connected to it.
 */
class DelegationMap extends Field
{
    public string $component = 'delegation-map';

    private const LIMIT = 40;

    public static function make($name = null, $attribute = null): static
    {
        $field = parent::make($name ?? 'Delegation map', $attribute ?? fn () => null);

        return $field->onlyOnDetail();
    }

    public function resolveForDisplay(Model $model, ?string $attribute = null): mixed
    {
        return null;
    }

    /**
     * Collect the delegation plus every delegation reachable through its users.
     *
     * @return array{users: array<int, array{id: int, name: string}>, delegations: array<int, array<string, mixed>>, focus: array<string, mixed>}
     */
    public function mapFor(WorkflowDelegation|Model $delegation): array
    {
        $userIds = [(int) $delegation->delegator_id, (int) $delegation->delegatee_id];
        $related = $delegation->newCollection([$delegation]);

        for ($depth = 0; $depth < 3; $depth++) {
            $more = WorkflowDelegation::query()
                ->with(['delegator:id,name', 'delegatee:id,name'])
                ->where(fn ($query) => $query->whereIn('delegator_id', $userIds)->orWhereIn('delegatee_id', $userIds))
                ->orderByDesc('starts_at')
                ->limit(self::LIMIT)
                ->get();

            $related = $related->concat($more)->unique('id')->take(self::LIMIT)->values();
            $userIds = $related->flatMap(fn ($item) => [(int) $item->delegator_id, (int) $item->delegatee_id])->unique()->values()->all();
        }

        $related->loadMissing(['delegator:id,name', 'delegatee:id,name']);

        $users = $related
            ->flatMap(fn ($item) => [$item->delegator, $item->delegatee])
            ->filter()
            ->unique('id')
            ->map(fn ($user) => ['id' => (int) $user->id, 'name' => (string) $user->name])
            ->values()
            ->all();

        $format = fn ($item) => [
            'id' => (int) $item->id,
            'delegator_id' => (int) $item->delegator_id,
            'delegatee_id' => (int) $item->delegatee_id,
            'starts_at' => $item->starts_at?->toDateString(),
            'ends_at' => $item->ends_at?->toDateString(),
            'current' => (bool) $item->is_active
                && $item->starts_at?->lte(today()) === true
                && $item->ends_at?->gte(today()) === true,
        ];

        return [
            'users' => $users,
            'delegations' => $related->map($format)->all(),
            'focus' => $format($delegation),
        ];
    }
}
