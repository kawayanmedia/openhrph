<?php

use App\Models\Payroll;
use App\Services\Payroll\Engine\EngineManager;
use App\Services\Payroll\Engine\EngineResult;
use App\Services\Payroll\Engine\PayrollEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Browser\Support\BrowserFixtures;

uses(RefreshDatabase::class);

it('previews and processes a payroll from the admin screen', function () {
    [, $owner] = BrowserFixtures::companyWithOwner();
    [$payroll, $employee] = BrowserFixtures::openPayroll($owner);

    $result = new EngineResult(
        payrollId: (int) $payroll->getKey(),
        employees: 1,
        gross: '9654.96',
        deductions: '1225.00',
        net: '8429.96',
        payslips: [[
            'employee_id' => $employee->id,
            'employee_number' => 'BROWSER-001',
            'name' => 'Ana Reyes',
            'gross' => '9654.96',
            'sss_employee' => '750.00',
            'philhealth_employee' => '375.00',
            'pagibig_employee' => '100.00',
            'withholding_tax' => '0.00',
            'total_deductions' => '1225.00',
            'net_pay' => '8429.96',
        ]],
        warnings: [],
        engineVersion: 'browser-1.0.0',
        dryRun: true,
    );

    $this->app->instance(EngineManager::class, new class($result) extends EngineManager
    {
        public function __construct(private EngineResult $result) {}

        public function engine(): PayrollEngine
        {
            return new class($this->result) implements PayrollEngine
            {
                public function __construct(private EngineResult $result) {}

                public function preview(Payroll $payroll): EngineResult
                {
                    return $this->result;
                }

                public function process(Payroll $payroll, bool $force = false): EngineResult
                {
                    return $this->result;
                }

                public function version(): ?string
                {
                    return 'browser-1.0.0';
                }
            };
        }
    });

    $page = visit('/app/login');

    $page->fill('#email', 'browser-owner@example.com')
        ->fill('#password', 'password')
        ->submit()
        ->assertPathIs('/app/dashboard');

    $page->navigate('/app/payroll/'.$payroll->getKey())
        ->assertSee('Payroll #'.$payroll->getKey())
        ->click('Refresh preview')
        ->assertSee('Ana Reyes')
        ->assertSee('8,429.96');

    $page->script('window.confirm = () => true;');

    $page->click('Process payroll')
        ->assertSee('Approve & lock')
        ->assertSee('Payroll register');

    expect($payroll->refresh()->status)->toBe(Payroll::STATUS_PROCESSED)
        ->and($payroll->processed_employees)->toBe(1)
        ->and($payroll->engine_version)->toBe('browser-1.0.0');
});
