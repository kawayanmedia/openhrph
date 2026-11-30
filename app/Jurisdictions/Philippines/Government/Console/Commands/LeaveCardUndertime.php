<?php

namespace App\Jurisdictions\Philippines\Government\Console\Commands;

use App\Console\Commands\SectorCommand;
use App\Jurisdictions\Philippines\Government\Services\LeaveCardPoster;
use App\Models\Company;
use App\Sectors\SectorManager;
use Illuminate\Support\Facades\DB;

/**
 * Re-posts the monthly leave-card undertime row from the timesheet minutes.
 *
 * Payroll processing posts the row for the months it touches; this command
 * repairs history or fills a month whose payroll ran before the posting
 * existed. A dry run only reports the rows that would change.
 */
class LeaveCardUndertime extends SectorCommand
{
    protected $signature = 'leave-card:undertime
        {year : Calendar year}
        {month? : Month 1-12; defaults to every month}
        {--company= : Limit to one company id}
        {--employee= : Limit to one employee id}
        {--apply : Write the leave-card rows}';

    protected $description = 'Post the monthly late and undertime minutes to the Government leave card';

    public function handle(LeaveCardPoster $poster): int
    {
        if (! $this->ensureSector()) {
            return self::FAILURE;
        }

        $year = (int) $this->argument('year');

        if ($year < 1900 || $year > 2999) {
            $this->error('Enter a four digit year.');

            return self::FAILURE;
        }

        $month = $this->argument('month') === null ? null : (int) $this->argument('month');

        if ($month !== null && ($month < 1 || $month > 12)) {
            $this->error('The month must be between 1 and 12.');

            return self::FAILURE;
        }

        $companies = $this->companies();

        if ($companies === []) {
            $this->warn('No Government company matched the request.');

            return self::SUCCESS;
        }

        $apply = (bool) $this->option('apply');
        $months = $month === null ? range(1, 12) : [$month];
        $rows = [];

        foreach ($companies as $companyId) {
            foreach ($months as $periodMonth) {
                foreach ($this->employeeMinutes($companyId, $year, $periodMonth) as $employeeId => $minutes) {
                    if ($this->option('employee') !== null && (int) $this->option('employee') !== (int) $employeeId) {
                        continue;
                    }

                    $rows[] = [$companyId, (int) $employeeId, $periodMonth, (int) $minutes];
                }
            }
        }

        if ($rows === []) {
            $this->info('No late or undertime minutes found.');

            return self::SUCCESS;
        }

        $this->table(
            ['Company', 'Employee', 'Month', 'Minutes'],
            array_map(fn (array $row): array => [$row[0], $row[1], $row[2], $row[3]], $rows),
        );

        if (! $apply) {
            $this->warn(sprintf('Dry run: %d leave-card row(s) would be written. Re-run with --apply.', count($rows)));

            return self::SUCCESS;
        }

        $written = 0;

        foreach ($rows as [$companyId, $employeeId, $periodMonth]) {
            if ($poster->postUndertimeForMonth($companyId, $employeeId, $year, $periodMonth) !== null) {
                $written++;
            }
        }

        $this->info(sprintf('%d leave-card undertime row(s) written.', $written));

        return self::SUCCESS;
    }

    /**
     * @return list<int>
     */
    private function companies(): array
    {
        $sector = app(SectorManager::class);

        return Company::query()
            ->when($this->option('company') !== null, fn ($query) => $query->whereKey((int) $this->option('company')))
            ->pluck('id')
            ->filter(fn ($id): bool => $sector->isGovernment((int) $id))
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Late plus undertime minutes per employee for one month.
     *
     * @return array<int, int> employee id => minutes
     */
    private function employeeMinutes(int $companyId, int $year, int $month): array
    {
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = date('Y-m-t', strtotime($start));

        return DB::table('timesheets')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->whereBetween('log_date', [$start, $end])
            ->selectRaw('employee_id, SUM(late_minutes + undertime_minutes) as minutes')
            ->groupBy('employee_id')
            ->havingRaw('SUM(late_minutes + undertime_minutes) > 0')
            ->pluck('minutes', 'employee_id')
            ->mapWithKeys(fn ($minutes, $employeeId): array => [(int) $employeeId => (int) $minutes])
            ->all();
    }
}
