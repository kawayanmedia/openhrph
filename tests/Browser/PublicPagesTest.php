<?php

it('renders both payroll calculators on the home page', function () {
    $page = visit('/');

    $page->assertTitle('Payroll Calculators | OpenHR PH')
        ->assertSee('Withholding Tax Calculator')
        ->assertSee('Take-Home Pay Calculator')
        ->assertNoSmoke()
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('computes withholding tax without a page reload', function () {
    $page = visit('/');

    $page->fill('#tax-basic-salary', '30000')
        ->click('#tax-calculator-form [data-submit]')
        ->assertVisible('#tax-calculator-result')
        ->assertDontSeeIn('#tax-result-withholding', '₱0.00')
        ->assertSeeIn('#tax-result-summary', 'Private');
});
