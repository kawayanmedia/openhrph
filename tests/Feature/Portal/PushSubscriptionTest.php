<?php

use App\Models\Company;
use App\Models\Employee;
use App\Models\PushSubscription;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->company = Company::factory()->create();

    app(TenantContext::class)->set($this->company->id);

    $this->employee = Employee::factory()->create(['company_id' => $this->company->id]);

    $this->user = User::factory()->forCompany($this->company)->create([
        'employee_id' => $this->employee->id,
    ]);
});

it('stores a browser push subscription for the signed-in employee', function (): void {
    $this->actingAs($this->user, 'portal')
        ->postJson(route('portal.push.subscribe'), [
            'endpoint' => 'https://push.example.com/subscription/abc',
            'keys' => [
                'p256dh' => 'public-key-value',
                'auth' => 'auth-token-value',
            ],
            'contentEncoding' => 'aes128gcm',
        ])
        ->assertOk();

    $this->assertDatabaseHas('push_subscriptions', [
        'user_id' => $this->user->id,
        'endpoint_hash' => PushSubscription::hashEndpoint('https://push.example.com/subscription/abc'),
        'content_encoding' => 'aes128gcm',
    ]);
});

it('removes a stored subscription for the signed-in employee', function (): void {
    $endpoint = 'https://push.example.com/subscription/def';

    PushSubscription::create([
        'user_id' => $this->user->id,
        'endpoint' => $endpoint,
        'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
        'public_key' => 'public-key-value',
        'auth_token' => 'auth-token-value',
        'content_encoding' => 'aes128gcm',
    ]);

    $this->actingAs($this->user, 'portal')
        ->deleteJson(route('portal.push.unsubscribe'), ['endpoint' => $endpoint])
        ->assertOk();

    $this->assertDatabaseMissing('push_subscriptions', [
        'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
    ]);
});
