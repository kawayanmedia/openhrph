<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\Support\BrowserFixtures;

uses(RefreshDatabase::class);

it('loads the main admin screens without smoke, script or console errors', function () {
    [, $owner] = BrowserFixtures::companyWithOwner();

    $this->actingAs($owner);

    $pages = visit([
        '/app/dashboard',
        '/app/resources/office',
        '/app/settings/general',
        '/app/reports/workforce-analytics',
    ]);

    $pages->assertNoSmoke()
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();

    [$dashboard, $offices, $settings, $analytics] = $pages;

    $dashboard->assertSee('Dashboard');
    $offices->assertSee('Offices / Locations');
    $settings->assertSee('General settings');
    $analytics->assertSee('Workforce analytics');
});
