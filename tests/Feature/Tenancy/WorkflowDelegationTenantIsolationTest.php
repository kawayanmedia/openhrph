<?php

use App\Models\Company;
use App\Models\User;
use App\Models\WorkflowDelegation;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowInstance;
use App\Models\WorkflowTask;
use App\Services\Workflow\ApproverResolver;
use App\Services\Workflow\WorkflowEngine;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Eloquent\ModelNotFoundException;

uses(RefreshDatabase::class);

it('does not allow a multi-company user to act on a task outside the active tenant', function (): void {
    $companyA = Company::factory()->create(['name' => 'Alpha']);
    $companyB = Company::factory()->create(['name' => 'Beta']);

    $user = User::factory()->forCompany($companyA)->create([
        'name' => 'Multi-company User',
        'email' => 'multi-company@example.com',
    ]);

    $user->companies()->attach($companyB->id, ['is_owner' => false]);

    app(TenantContext::class)->set($companyA->id);

    $foreignTask = new WorkflowTask([
        'company_id' => $companyB->id,
        'assigned_user_id' => $user->id,
        'assignee_type' => 'user',
        'assignee_id' => $user->id,
        'status' => WorkflowTask::STATUS_PENDING,
    ]);

    expect(app(ApproverResolver::class)->canAct($foreignTask, $user))->toBeFalse();
});

it('filters pending workflow tasks and blocks actions outside the active company for multi-company users', function (): void {
    $companyA = Company::factory()->create(['name' => 'Alpha']);
    $companyB = Company::factory()->create(['name' => 'Beta']);

    $user = User::factory()->forCompany($companyA)->create([
        'name' => 'Multi-company Workflow User',
        'email' => 'multi-workflow@example.com',
    ]);
    $user->companies()->attach($companyB->id, ['is_owner' => false]);

    $taskA = app(TenantContext::class)->run($companyA->id, function () use ($companyA, $user) {
        $definition = WorkflowDefinition::create([
            'company_id' => $companyA->id,
            'code' => 'TENANT-A-TEST',
            'name' => 'Alpha Test Workflow',
            'configuration' => ['steps' => []],
            'is_active' => true,
        ]);

        $instance = WorkflowInstance::create([
            'company_id' => $companyA->id,
            'workflow_definition_id' => $definition->id,
            'definition_version' => 1,
            'definition_snapshot' => ['steps' => []],
            'subject_type' => 'test-subject',
            'subject_id' => 1,
            'status' => WorkflowInstance::STATUS_UNDER_REVIEW,
            'initiated_by' => $user->id,
        ]);

        return \App\Models\WorkflowTask::create([
            'company_id' => $companyA->id,
            'workflow_instance_id' => $instance->id,
            'step_key' => 'alpha-step',
            'step_name' => 'Alpha Approval',
            'assignee_type' => 'user',
            'assignee_id' => $user->id,
            'assigned_user_id' => $user->id,
            'status' => \App\Models\WorkflowTask::STATUS_PENDING,
        ]);
    });

    $taskB = app(TenantContext::class)->run($companyB->id, function () use ($companyB, $user) {
        $definition = WorkflowDefinition::create([
            'company_id' => $companyB->id,
            'code' => 'TENANT-B-TEST',
            'name' => 'Beta Test Workflow',
            'configuration' => ['steps' => []],
            'is_active' => true,
        ]);

        $instance = WorkflowInstance::create([
            'company_id' => $companyB->id,
            'workflow_definition_id' => $definition->id,
            'definition_version' => 1,
            'definition_snapshot' => ['steps' => []],
            'subject_type' => 'test-subject',
            'subject_id' => 2,
            'status' => WorkflowInstance::STATUS_UNDER_REVIEW,
            'initiated_by' => $user->id,
        ]);

        return \App\Models\WorkflowTask::create([
            'company_id' => $companyB->id,
            'workflow_instance_id' => $instance->id,
            'step_key' => 'beta-step',
            'step_name' => 'Beta Approval',
            'assignee_type' => 'user',
            'assignee_id' => $user->id,
            'assigned_user_id' => $user->id,
            'status' => \App\Models\WorkflowTask::STATUS_PENDING,
        ]);
    });

    app(TenantContext::class)->set($companyA->id);
    $engine = app(WorkflowEngine::class);

    expect($engine->pendingTasksFor($user)->pluck('id')->all())->toBe([$taskA->id]);

    expect(fn () => $engine->approve($taskB, $user))->toThrow(ModelNotFoundException::class);
});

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
