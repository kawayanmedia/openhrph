<?php

namespace App\Livewire\Admin;

use App\Models\Company as CompanyModel;
use App\Services\Company\CompanyProvisioner;
use App\Support\Installation\Installation;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

class CompanySwitcher extends Component
{
    public bool $creating = false;

    public string $newCompanyName = '';

    public string $newCompanyCode = '';

    /**
     * Switch the active company for the signed-in user.
     */
    public function switchTo(int $companyId)
    {
        $user = Auth::user();

        abort_unless($user !== null && $user->belongsToCompany($companyId), 403);

        $this->activateCompany($companyId);

        return redirect()->route('admin.dashboard');
    }

    /**
     * Open the inline create-company form.
     */
    public function openCreate(): void
    {
        abort_unless($this->canCreateCompany(), 403);

        $this->resetValidation();
        $this->newCompanyName = '';
        $this->newCompanyCode = '';
        $this->creating = true;
    }

    public function cancelCreate(): void
    {
        $this->resetValidation();
        $this->creating = false;
    }

    /**
     * Create a company under the signed-in owner and make it the active one.
     */
    public function createCompany()
    {
        $user = Auth::user();

        abort_unless($user !== null, 403);

        Gate::authorize('create', CompanyModel::class);

        $this->newCompanyName = trim($this->newCompanyName);
        $this->newCompanyCode = trim($this->newCompanyCode);

        $validated = $this->validate([
            'newCompanyName' => ['required', 'string', 'max:64'],
            'newCompanyCode' => ['nullable', 'string', 'max:32', Rule::unique('companies', 'code')],
        ]);

        $company = new CompanyModel;
        $company->forceFill([
            'user_id' => $user->getKey(),
            'name' => $validated['newCompanyName'],
            'code' => ($validated['newCompanyCode'] ?? '') !== '' ? $validated['newCompanyCode'] : null,
            'type' => Installation::sector() ?? Installation::SECTOR_PRIVATE,
            'email' => $user->email,
        ])->save();

        app(CompanyProvisioner::class)->provision($company, $user);

        $this->creating = false;

        $this->activateCompany((int) $company->getKey());

        return redirect()->route('admin.dashboard');
    }

    public function render()
    {
        return view('livewire.admin.company-switcher', [
            'companies' => Auth::user()?->companyMemberships() ?? collect(),
            'activeCompanyId' => app(TenantContext::class)->id() ?? Auth::user()?->company_id,
            'canCreateCompany' => $this->canCreateCompany(),
        ]);
    }

    private function activateCompany(int $companyId): void
    {
        Auth::user()?->forceFill(['company_id' => $companyId])->save();

        session([config('tenancy.session_key') => $companyId]);

        app(TenantContext::class)->set($companyId);
    }

    private function canCreateCompany(): bool
    {
        return Auth::user()?->can('create', CompanyModel::class) ?? false;
    }
}
