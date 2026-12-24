<?php

use App\Models\Company;
use App\Models\Employee;
use App\Models\Employment;
use App\Models\User;
use App\Services\Employment\EmploymentService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('rejects starting employment for an employee from another tenant at the service layer', function (): void {
    $companyA = Company::factory()->create(['name' => 'Alpha']);
    $companyB = Company::factory()->create(['name' => 'Beta']);

    $userA = User::factory()->forCompany($companyA)->create([
        'owner' => true,
        'name' => 'Alpha Admin',
        'email' => 'alpha-employment-admin@example.com',
    ]);

    $foreignEmployee = app(TenantContext::class)->run($companyB->id, fn () => Employee::factory()->create([
        'company_id' => $companyB->id,
    ]));

    app(TenantContext::class)->set($companyA->id);

    expect(fn () => app(EmploymentService::class)->start($foreignEmployee, [
        'classification' => Employment::CLASSIFICATION_REGULAR,
        'start_date' => '2026-01-01',
    ], $userA))->toThrow(AuthorizationException::class);

    expect(app(TenantContext::class)->run($companyB->id, fn () => Employment::query()->count()))->toBe(0);
});
