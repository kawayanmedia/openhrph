<?php

use App\Livewire\Admin\CompanySwitcher;
use App\Models\Company;
use App\Models\Group;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->companyA = Company::factory()->create(['name' => 'Alpha']);
    $this->companyB = Company::factory()->create(['name' => 'Beta']);
    $this->companyC = Company::factory()->create(['name' => 'Gamma']);

    $this->user = User::factory()->forCompany($this->companyA)->create([
        'owner' => true,
        'email' => 'multi@example.com',
        'password' => 'secret',
    ]);

    $this->user->companies()->attach($this->companyA->id, ['is_owner' => true]);
    $this->user->companies()->attach($this->companyB->id, ['is_owner' => false]);
});

it('switches the active company for a member', function () {
    $this->actingAs($this->user);

    Livewire::test(CompanySwitcher::class)
        ->call('switchTo', $this->companyB->id)
        ->assertRedirect(route('admin.dashboard'));

    expect($this->user->refresh()->company_id)->toBe($this->companyB->id)
        ->and(session(config('tenancy.session_key')))->toBe($this->companyB->id);
});

it('rejects switching to a company the user does not belong to', function () {
    $this->actingAs($this->user);

    expect(fn () => (new CompanySwitcher)->switchTo($this->companyC->id))
        ->toThrow(HttpException::class);

    expect($this->user->refresh()->company_id)->toBe($this->companyA->id);
});

it('creates a company from the switcher and activates it', function () {
    $owner = User::factory()->forCompany($this->companyA)->create([
        'owner' => false,
        'email' => 'founder@example.com',
    ]);

    $owner->companies()->attach($this->companyA->id, ['is_owner' => true]);

    $this->actingAs($owner);

    Livewire::test(CompanySwitcher::class)
        ->assertSee('Create new company')
        ->call('openCreate')
        ->set('newCompanyName', 'Delta Holdings')
        ->set('newCompanyCode', 'DELTA')
        ->call('createCompany')
        ->assertRedirect(route('admin.dashboard'));

    $delta = Company::query()->where('name', 'Delta Holdings')->first();

    expect($delta)->not->toBeNull()
        ->and((int) $delta->user_id)->toBe($owner->getKey())
        ->and($owner->fresh()->ownsCompany((int) $delta->getKey()))->toBeTrue()
        ->and((int) $owner->fresh()->company_id)->toBe((int) $delta->getKey())
        ->and(session(config('tenancy.session_key')))->toBe((int) $delta->getKey())
        ->and(Group::withoutTenant()->where('company_id', $delta->getKey())->where('name', 'Administrator')->exists())->toBeTrue();
});

it('hides the create action from members who do not own a company', function () {
    $staff = User::factory()->forCompany($this->companyA)->create([
        'owner' => false,
        'email' => 'staff-member@example.com',
    ]);

    $staff->companies()->attach($this->companyA->id, ['is_owner' => false]);
    $staff->companies()->attach($this->companyB->id, ['is_owner' => false]);

    $this->actingAs($staff);

    Livewire::test(CompanySwitcher::class)
        ->assertSee('Alpha')
        ->assertDontSee('Create new company');

    expect(fn () => (new CompanySwitcher)->createCompany())
        ->toThrow(AuthorizationException::class);

    expect(Company::query()->where('name', 'Delta Holdings')->exists())->toBeFalse();
});

it('validates the company name and code when creating from the switcher', function () {
    $owner = User::factory()->forCompany($this->companyA)->create([
        'owner' => false,
        'email' => 'validator@example.com',
    ]);

    $owner->companies()->attach($this->companyA->id, ['is_owner' => true]);

    $this->actingAs($owner);

    Livewire::test(CompanySwitcher::class)
        ->call('openCreate')
        ->call('createCompany')
        ->assertHasErrors(['newCompanyName' => 'required']);

    Company::factory()->create(['code' => 'TAKEN', 'type' => 'Private']);

    Livewire::test(CompanySwitcher::class)
        ->call('openCreate')
        ->set('newCompanyName', 'Epsilon')
        ->set('newCompanyCode', 'TAKEN')
        ->call('createCompany')
        ->assertHasErrors(['newCompanyCode' => 'unique']);

    expect(Company::query()->where('name', 'Epsilon')->exists())->toBeFalse();
});

it('shows the switcher to a single-company owner so they can create another company', function () {
    $owner = User::factory()->forCompany($this->companyA)->create([
        'owner' => false,
        'email' => 'solo-owner@example.com',
    ]);

    $owner->companies()->attach($this->companyA->id, ['is_owner' => true]);

    $this->actingAs($owner);

    Livewire::test(CompanySwitcher::class)
        ->assertSee('Alpha')
        ->assertSee('Create new company');
});
