<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Browser\Support\BrowserFixtures;

uses(RefreshDatabase::class);

beforeEach(function () {
    RateLimiter::clear('admin-login:browser-owner@example.com|127.0.0.1');
});

it('redirects guests to the sign in page', function () {
    visit('/app/dashboard')
        ->assertPathIs('/app/login')
        ->assertSee('Sign in to the workspace');
});

it('signs a company owner in with valid credentials', function () {
    [, $owner] = BrowserFixtures::companyWithOwner();

    visit('/app/login')
        ->fill('#email', 'browser-owner@example.com')
        ->fill('#password', 'password')
        ->submit()
        ->assertPathIs('/app/dashboard')
        ->assertSee('Dashboard');

    $this->assertAuthenticatedAs($owner);
});

it('rejects invalid credentials and stays on the sign in page', function () {
    BrowserFixtures::companyWithOwner();

    visit('/app/login')
        ->fill('#email', 'browser-owner@example.com')
        ->fill('#password', 'wrong-password')
        ->submit()
        ->assertPathIs('/app/login')
        ->assertSee('These credentials do not match our records.');
});

it('signs a signed in owner out again', function () {
    [, $owner] = BrowserFixtures::companyWithOwner();

    $this->actingAs($owner);

    visit('/app/dashboard')
        ->assertSee('Dashboard')
        ->click('header details > summary')
        ->click('Sign out')
        ->assertPathIs('/app/login');
});
