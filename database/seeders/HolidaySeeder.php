<?php

namespace Database\Seeders;

use App\Support\Installation\Installation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Imports the bundled holiday calendars for every company.
 *
 * The command is company-scoped, so rerunning it after creating a company is
 * safe. Import the current and following year so payroll calendars can be
 * prepared ahead of the next payroll year.
 */
class HolidaySeeder extends Seeder
{
    public function run(): void
    {
        $country = Installation::countryCode();

        if (Installation::statutoryDriver($country) !== 'ph') {
            return;
        }

        $provider = Installation::jurisdiction()->holidays();

        foreach ([now()->year, now()->addYear()->year] as $year) {
            if ($provider->calendar($year) === []) {
                continue;
            }

            Artisan::call('payroll:holidays:import', ['--year' => $year]);
        }
    }
}
