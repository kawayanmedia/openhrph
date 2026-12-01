<?php

namespace App\Console\Commands;

use App\Enums\HrModule;
use App\Enums\ModulePreset;
use App\Jurisdictions\Support\JurisdictionManager;
use App\Jurisdictions\Support\JurisdictionRegistry;
use App\Models\InstallationSetting;
use App\Models\Payroll;
use App\Sectors\Catalogues\SectorCatalogue;
use App\Sectors\SectorManager;
use App\Support\Features\ModuleFlags;
use App\Support\Installation\Installation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Configures a new installation: sector, country and payroll defaults.
 *
 * The sector is locked here so every company in the database (and every
 * company created later) is marked as Government or Private. The country
 * selects which statutory driver and profile the payroll engine uses.
 */
class InstallApplication extends Command
{
    protected $signature = 'openhr:install
        {--sector= : Government or private}
        {--country= : ISO 3166-1 alpha-2 country code}
        {--currency= : ISO 4217 currency code}
        {--locale= : Locale, for example en_PH}
        {--timezone= : Timezone, for example Asia/Manila}
        {--modules= : Module preset (core, essentials, talent, compliance, full) or a comma-separated list of module keys}
        {--force : Reconfigure an existing installation}
        {--skip-statutory : Do not import the statutory schedule}';

    protected $description = 'Configure the installation sector, country and payroll defaults';

    public function handle(): int
    {
        $installed = Installation::installed();
        $existingCountry = Installation::countryCode();

        if ($installed && ! $this->option('force')) {
            $this->error('This installation is already configured. Re-run with --force to change it.');

            return self::FAILURE;
        }

        try {
            $sector = $this->resolveSector();
            $country = $this->resolveCountry();
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($installed && $country !== $existingCountry) {
            if ($this->hasProcessedPayroll()) {
                $this->warn("This installation already has processed payrolls. Changing the country from {$existingCountry} to {$country} changes which statutory rows future runs read; historical runs stay on their original tables.");
            } else {
                $this->warn("Changing the country from {$existingCountry} to {$country} changes the statutory driver for future payroll runs.");
            }
        }

        $profile = Installation::countryProfile($country);

        $currency = strtoupper((string) ($this->option('currency') ?: ($profile['currency'] ?? 'PHP')));
        $locale = (string) ($this->option('locale') ?: ($profile['locale'] ?? 'en'));
        $timezone = (string) ($this->option('timezone') ?: ($profile['timezone'] ?? config('app.timezone', 'UTC')));

        if (! preg_match('/^[A-Z]{2}$/', $country)) {
            $this->error('The country must be a two-letter ISO 3166-1 code, for example PH.');

            return self::FAILURE;
        }

        $modules = null;

        if (! $installed || trim((string) $this->option('modules')) !== '') {
            try {
                $modules = $this->resolveModules((string) $this->option('modules'), $sector);
            } catch (\RuntimeException $e) {
                $this->error($e->getMessage());

                return self::FAILURE;
            }
        }

        DB::transaction(function () use ($sector, $country, $currency, $locale, $timezone): void {
            foreach ([
                Installation::KEY_SECTOR => $sector,
                Installation::KEY_COUNTRY => $country,
                Installation::KEY_CURRENCY => $currency,
                Installation::KEY_LOCALE => $locale,
                Installation::KEY_TIMEZONE => $timezone,
                Installation::KEY_INSTALLED_AT => now()->toDateTimeString(),
            ] as $key => $value) {
                InstallationSetting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => (string) $value],
                );
            }

            DB::table('companies')->update([
                'type' => $sector,
                'country_code' => $country,
                'updated_at' => now(),
            ]);
        });

        Installation::forget();
        app(SectorManager::class)->reset();

        $companyCount = DB::table('companies')->count();

        $this->info("Installation configured for {$sector} organisations in {$country}.");
        $this->line("  Companies marked: {$companyCount}");
        $this->line("  Currency: {$currency} · Locale: {$locale} · Timezone: {$timezone}");

        $this->seedSectorCatalogues($sector);
        Installation::jurisdiction($country)->install();

        if (! $this->option('skip-statutory')) {
            $this->importStatutory($country);
        }

        $this->importHolidays($country);

        if ($modules !== null) {
            $this->applyModules($modules);
        }

        return self::SUCCESS;
    }

    /**
     * Resolve the optional modules chosen on the command line or interactively.
     *
     * Accepts a preset key, a comma-separated list of module keys, or nothing
     * for Core only.
     *
     * @return array<int, HrModule>
     */
    private function resolveModules(string $option, string $sector): array
    {
        $option = trim($option);

        if ($option !== '') {
            if ($preset = ModulePreset::tryFromKey($option)) {
                return $preset->modules();
            }

            $modules = [];

            foreach (explode(',', $option) as $key) {
                $key = strtolower(trim($key));

                if ($key === '' || $key === ModulePreset::Core->value) {
                    continue;
                }

                $module = HrModule::tryFrom($key);

                if ($module === null) {
                    throw new \RuntimeException(
                        "Unknown module [{$key}]. Use a preset or one of: ".implode(', ', array_keys(HrModule::options())).'.',
                    );
                }

                $modules[$module->value] = $module;
            }

            return array_values($modules);
        }

        if (! $this->input->isInteractive() || app()->runningUnitTests()) {
            return ModulePreset::Core->modules();
        }

        $choices = [];

        foreach (ModulePreset::cases() as $preset) {
            $label = $preset->value.' — '.$preset->label();

            if ($preset->recommendedFor($sector)) {
                $label .= ' (recommended)';
            }

            $choices[$preset->value] = $label;
        }

        $answer = (string) $this->choice(
            'Which HR modules will your team use? Existing data is kept when a module is hidden.',
            $choices,
            ModulePreset::Core->value,
        );

        return (ModulePreset::tryFrom($answer) ?? ModulePreset::Core)->modules();
    }

    /**
     * Persist the chosen modules and record that the installation is configured.
     *
     * @param  array<int, HrModule>  $modules
     */
    private function applyModules(array $modules): void
    {
        $flags = app(ModuleFlags::class);

        $flags->applyPreset(ModulePreset::Core);

        foreach ($modules as $module) {
            if ($flags->locked($module)) {
                continue;
            }

            $flags->setWithDependencies($module, true);
        }

        $enabled = array_values(array_filter(
            HrModule::cases(),
            fn (HrModule $module): bool => $flags->enabled($module),
        ));

        $this->line('  HR modules: '.($enabled === []
            ? 'Core only'
            : implode(', ', array_map(fn (HrModule $module): string => $module->label(), $enabled))));
    }

    private function resolveSector(): string
    {
        $option = $this->option('sector');

        if (is_string($option) && trim($option) !== '') {
            $sector = Installation::normalizeSector($option);

            if ($sector === null) {
                throw new \RuntimeException('The sector must be Government or Private.');
            }

            return $sector;
        }

        if (! $this->input->isInteractive()) {
            throw new \RuntimeException('The sector is required. Pass --sector=Government or --sector=Private.');
        }

        $choice = $this->choice(
            'Will this installation be used by Government or Private organisations?',
            [Installation::SECTOR_GOVERNMENT, Installation::SECTOR_PRIVATE],
            Installation::SECTOR_PRIVATE,
        );

        return Installation::normalizeSector((string) $choice) ?? Installation::SECTOR_PRIVATE;
    }

    private function resolveCountry(): string
    {
        /** @var array<string, array<string, mixed>> $countries */
        $countries = (array) config('payroll.countries', []);

        $option = $this->option('country');

        if (is_string($option) && trim($option) !== '') {
            $code = $option |> trim(...) |> strtoupper(...);

            if (! array_key_exists($code, $countries) && ! app(JurisdictionRegistry::class)->has($code)) {
                throw new \RuntimeException("Unknown country [{$code}]. Add a jurisdiction module or a config/payroll.php profile first.");
            }

            return $code;
        }

        if (! $this->input->isInteractive()) {
            throw new \RuntimeException('The country is required. Pass --country=PH (or another configured code).');
        }

        $choices = [];

        foreach ($countries as $code => $profile) {
            $choices[] = $code.' — '.($profile['name'] ?? $code);
        }

        foreach (app(JurisdictionManager::class)->all() as $code => $jurisdiction) {
            if (! isset($countries[$code])) {
                $choices[] = $code.' — '.$jurisdiction->name();
            }
        }

        $answer = (string) $this->choice('Which country payroll rules should be used?', $choices, 0);

        return strtoupper(substr($answer, 0, 2));
    }

    private function importHolidays(string $country): void
    {
        $provider = Installation::jurisdiction($country)->holidays();
        $year = (int) now()->year;

        if ($provider->calendar($year) === []) {
            $this->line('  Holidays: none bundled for '.$year.'; import them with payroll:holidays:import.');

            return;
        }

        $companies = DB::table('companies')->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $count = 0;

        foreach ($companies as $companyId) {
            $count += $provider->import($companyId, $year);
        }

        $this->line('  Holidays imported: '.$count);
    }

    private function hasProcessedPayroll(): bool
    {
        return Payroll::withoutTenant()
            ->whereIn('status', [Payroll::STATUS_PROCESSED, Payroll::STATUS_APPROVED, Payroll::STATUS_CLOSED])
            ->exists();
    }

    private function seedSectorCatalogues(string $sector): void
    {
        $counts = SectorCatalogue::seedAll($sector);

        $this->line("  Employment types created: {$counts['employment_types']}");
        $this->line("  Leave types created: {$counts['leave_types']}");
        $this->line("  Deduction templates created: {$counts['deductions']}");
        $this->line("  Loan types created: {$counts['loans']}");
        $this->line("  Compensation templates synced: {$counts['compensations']}");
    }

    private function importStatutory(string $country): void
    {
        $exitCode = Artisan::call('payroll:statutory:import', ['--country' => $country]);

        if ($exitCode !== self::SUCCESS) {
            $this->warn('The statutory import did not complete. Run `php artisan payroll:statutory:import --country='.$country.'` to retry.');
        }

        $output = trim(Artisan::output());

        if ($output !== '') {
            $this->line($output);
        }
    }
}
