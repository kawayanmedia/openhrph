<?php

namespace App\Livewire\Admin\Setup;

use App\Livewire\Admin\Support\Navigation;
use App\Models\AdminNavPin;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Lets a user pin the handful of screens they use most to the top of the
 * sidebar. Pins are per user and per company, and only ever reference the
 * filtered menu, so they cannot expose a hidden module.
 */
#[Layout('layouts.admin')]
class NavigationPreferences extends Component
{
    /**
     * @var array<int, string>
     */
    public array $pinned = [];

    public function mount(): void
    {
        abort_unless(Auth::user()?->can(config('admin.gate')), 403);

        $this->pinned = Navigation::pins()->pluck('key')->all();
    }

    public function togglePin(string $key): void
    {
        $user = Auth::user();
        $companyId = app(TenantContext::class)->id();

        abort_unless($user !== null && $companyId !== null, 403);

        $existing = AdminNavPin::query()
            ->where('company_id', $companyId)
            ->where('user_id', $user->getKey())
            ->where('item_key', $key)
            ->first();

        if ($existing !== null) {
            $existing->delete();
        } elseif (array_key_exists($key, Navigation::flatten())) {
            $next = (int) AdminNavPin::query()
                ->where('company_id', $companyId)
                ->where('user_id', $user->getKey())
                ->max('sort_order');

            AdminNavPin::create([
                'company_id' => $companyId,
                'user_id' => $user->getKey(),
                'item_key' => $key,
                'sort_order' => $next + 1,
            ]);
        }

        $this->pinned = Navigation::pins()->pluck('key')->all();
    }

    public function clearPins(): void
    {
        $user = Auth::user();
        $companyId = app(TenantContext::class)->id();

        abort_unless($user !== null && $companyId !== null, 403);

        AdminNavPin::query()
            ->where('company_id', $companyId)
            ->where('user_id', $user->getKey())
            ->delete();

        $this->pinned = [];
    }

    public function render()
    {
        $items = collect(Navigation::flatten())
            ->groupBy(fn (array $item): string => $item['section'] ?? 'General');

        return view('livewire.admin.setup.navigation', [
            'items' => $items,
        ])->title('Customize navigation');
    }
}
