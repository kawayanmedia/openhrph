<?php

use App\Jurisdictions\Philippines\Government\Models\LeaveCardEntry;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Support\Installation\Installation;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Installation::set(Installation::KEY_SECTOR, Installation::SECTOR_GOVERNMENT);

    $this->company = Company::factory()->create(['type' => 'Government']);
    app(TenantContext::class)->set($this->company);

    $this->employee = Employee::factory()->create(['company_id' => $this->company->id]);
    $this->user = User::factory()->forCompany($this->company)->create(['owner' => true]);
});

it('lists the leave card ledger for a government agency', function (): void {
    LeaveCardEntry::query()->create([
        'employee_id' => $this->employee->id,
        'particulars' => '3 VL',
        'action_take' => 'February 2-4, 2026',
        'date' => '2026-02-02',
        'v_abs' => 3,
        'enabled' => true,
    ]);

    $this->actingAs($this->user)
        ->get(route('admin.resource.index', 'leave-card-entry'))
        ->assertOk()
        ->assertSee('3 VL')
        ->assertSee('February 2-4, 2026');
});

it('keeps the leave card ledger off a private installation', function (): void {
    Installation::set(Installation::KEY_SECTOR, Installation::SECTOR_PRIVATE);

    $private = Company::factory()->create(['type' => 'Private']);
    $user = User::factory()->forCompany($private)->create(['owner' => true]);

    $this->actingAs($user)
        ->get(route('admin.resource.index', 'leave-card-entry'))
        ->assertNotFound();
});
