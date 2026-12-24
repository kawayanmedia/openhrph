<?php

use App\Models\Company;
use App\Models\Employee;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('does not match or ingest an employee punch from another tenant using a company API key', function (): void {
    $companyA = Company::factory()->create(['name' => 'Alpha']);
    $companyB = Company::factory()->create(['name' => 'Beta']);

    $plainKey = 'alpha-synthetic-api-key';
    $companyA->forceFill(['api_key' => hash('sha256', $plainKey)])->save();

    app(TenantContext::class)->run($companyB->id, fn () => Employee::factory()->create([
        'company_id' => $companyB->id,
        'employee_number' => 'BETA-EMP-0001',
        'biometric_id' => 'BETA-BIO-0001',
        'first_name' => 'Beta',
        'last_name' => 'Employee',
    ]));

    $response = $this->withHeader('X-Company-Key', $plainKey)
        ->postJson('/api/attendance/logs', [
            'logs' => [[
                'employee_number' => 'BETA-EMP-0001',
                'at' => now()->toIso8601String(),
                'type' => 'in',
            ]],
        ]);

    $response->assertOk()
        ->assertJsonPath('data.accepted', 0)
        ->assertJsonPath('data.unmatched', 1);
});
