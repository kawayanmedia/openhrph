<?php

use App\Models\Company;
use App\Models\User;
use App\Models\WorkflowDelegation;
use App\Models\WorkflowTask;
use App\Services\Workflow\ApproverResolver;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('does not allow a delegation from another tenant to authorize workflow task actions', function (): void {
    $companyA = Company::factory()->create(['name' => 'Alpha']);
    $companyB = Company::factory()->create(['name' => 'Beta']);

    $delegator = User::factory()->forCompany($companyA)->create([
        'name' => 'Alpha Delegator',
        'email' => 'delegator@example.com',
    ]);

    $delegatee = User::factory()->forCompany($companyA)->create([
        'name' => 'Alpha Delegatee',
        'email' => 'delegatee@example.com',
    ]);

    app(TenantContext::class)->run($companyB->id, fn () => WorkflowDelegation::create([
        'company_id' => $companyB->id,
        'delegator_id' => $delegator->id,
        'delegatee_id' => $delegatee->id,
        'starts_at' => now()->subDay()->toDateString(),
        'ends_at' => now()->addDay()->toDateString(),
        'reason' => 'Synthetic foreign tenant delegation fixture',
        'is_active' => true,
    ]));

    app(TenantContext::class)->set($companyA->id);

    $task = new WorkflowTask([
        'company_id' => $companyA->id,
        'assigned_user_id' => $delegator->id,
        'assignee_type' => 'user',
        'assignee_id' => $delegator->id,
        'status' => WorkflowTask::STATUS_PENDING,
    ]);

    $resolver = app(ApproverResolver::class);

    expect($resolver->canAct($task, $delegatee))->toBeFalse();

    WorkflowDelegation::create([
        'company_id' => $companyA->id,
        'delegator_id' => $delegator->id,
        'delegatee_id' => $delegatee->id,
        'starts_at' => now()->subDay()->toDateString(),
        'ends_at' => now()->addDay()->toDateString(),
        'reason' => 'Synthetic same tenant delegation fixture',
        'is_active' => true,
    ]);

    expect($resolver->canAct($task, $delegatee))->toBeTrue();
});
