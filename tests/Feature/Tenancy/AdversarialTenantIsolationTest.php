<?php

use App\Exceptions\Tenancy\CrossTenantWriteException;
use App\Http\Middleware\ResolveTenant;
use App\Models\Company;
use App\Models\Office;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Http\Request;
use Tests\Fixtures\FakeQueueJob;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->companyA = Company::factory()->create(['name' => 'Alpha']);
    $this->companyB = Company::factory()->create(['name' => 'Beta']);

    $this->officeA = app(TenantContext::class)->run(
        $this->companyA->id,
        fn () => Office::factory()->create(['code' => 'A', 'name' => 'Alpha Office']),
    );

    $this->officeB = app(TenantContext::class)->run(
        $this->companyB->id,
        fn () => Office::factory()->create(['code' => 'B', 'name' => 'Beta Office']),
    );
});

it('denies cross-tenant reads and only returns the active tenant records', function () {
    app(TenantContext::class)->set($this->companyA->id);

    expect(Office::query()->pluck('name')->all())->toBe(['Alpha Office'])
        ->and(Office::query()->whereKey($this->officeB->id)->exists())->toBeFalse();
});

it('rejects explicit cross-tenant creates and tenant reassignment', function () {
    app(TenantContext::class)->set($this->companyA->id);

    expect(fn () => Office::create([
        'company_id' => $this->companyB->id,
        'code' => 'FOREIGN',
        'name' => 'Foreign Office',
    ]))->toThrow(CrossTenantWriteException::class);

    $office = Office::query()->findOrFail($this->officeA->id);
    $office->company_id = $this->companyB->id;

    expect(fn () => $office->save())->toThrow(CrossTenantWriteException::class);
});

it('restores tenant context after successful and failed nested callbacks', function () {
    $context = app(TenantContext::class);
    $context->set($this->companyA->id);

    $result = $context->run($this->companyB->id, function () use ($context) {
        expect($context->id())->toBe($this->companyB->id);

        return 'completed';
    });

    expect($result)->toBe('completed')
        ->and($context->id())->toBe($this->companyA->id);

    try {
        $context->run($this->companyB->id, function () use ($context) {
            expect($context->id())->toBe($this->companyB->id);
            throw new RuntimeException('synthetic tenant callback failure');
        });
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('synthetic tenant callback failure');
    }

    expect($context->id())->toBe($this->companyA->id);
});

it('clears tenant context when request middleware throws downstream', function () {
    $context = app(TenantContext::class);
    $context->set($this->companyA->id);
    $request = Request::create('http://unmapped.test/app', 'GET');

    expect(fn () => app(ResolveTenant::class)->handle(
        $request,
        fn () => throw new RuntimeException('synthetic request failure'),
    ))->toThrow(RuntimeException::class, 'synthetic request failure');

    expect($context->has())->toBeFalse();
});

it('cleans tenant context after successful, exceptional, and failed queue job events', function () {
    $context = app(TenantContext::class);
    $job = new FakeQueueJob(['tenant_id' => $this->companyB->id]);

    foreach ([
        JobProcessed::class,
        JobExceptionOccurred::class,
        JobFailed::class,
    ] as $terminalEvent) {
        $context->forget();
        event(new JobProcessing('database', $job));

        expect($context->id())->toBe($this->companyB->id);

        if ($terminalEvent === JobProcessed::class) {
            event(new JobProcessed('database', $job));
        } elseif ($terminalEvent === JobExceptionOccurred::class) {
            event(new JobExceptionOccurred('database', $job, new RuntimeException('synthetic job exception')));
        } else {
            event(new JobFailed('database', $job, new RuntimeException('synthetic job failure')));
        }

        expect($context->has())->toBeFalse();
    }
});
