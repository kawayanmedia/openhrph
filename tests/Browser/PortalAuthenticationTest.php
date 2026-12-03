<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\Support\BrowserFixtures;

uses(RefreshDatabase::class);

it('redirects guests away from the portal dashboard', function () {
    visit('/portal/dashboard')
        ->assertPathIs('/portal/login')
        ->assertSee('Sign in to your account');
});

it('signs a user into the portal dashboard', function () {
    [, $user] = BrowserFixtures::companyWithOwner(['email' => 'portal-user@example.com']);

    visit('/portal/login')
        ->fill('#email', 'portal-user@example.com')
        ->fill('#password', 'password')
        ->click('form button[type="submit"]')
        ->assertPathIs('/portal/dashboard')
        ->assertSee('Quick actions');
});

it('shows an error for invalid portal credentials', function () {
    BrowserFixtures::companyWithOwner(['email' => 'portal-user@example.com']);

    visit('/portal/login')
        ->fill('#email', 'portal-user@example.com')
        ->fill('#password', 'wrong-password')
        ->click('form button[type="submit"]')
        ->assertPathIs('/portal/login')
        ->assertSee('Invalid Email or Password');
});
