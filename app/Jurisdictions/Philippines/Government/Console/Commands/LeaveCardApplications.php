<?php

namespace App\Jurisdictions\Philippines\Government\Console\Commands;

use App\Console\Commands\SectorCommand;
use App\Jurisdictions\Philippines\Government\Services\LeaveCardPoster;

/**
 * Backfills the CSC leave card from approved rows of the imported
 * `leave_applications` table.
 *
 * The legacy screen approved applications without writing the ledger, so an
 * upgraded database has approved leave that the official card never recorded.
 */
class LeaveCardApplications extends SectorCommand
{
    protected $signature = 'leave-card:applications
        {from : First date encoded, Y-m-d}
        {to : Last date encoded, Y-m-d}
        {--company= : Limit to one company id}
        {--apply : Write the leave-card rows}';

    protected $description = 'Post approved legacy leave applications to the Government leave card';

    public function handle(LeaveCardPoster $poster): int
    {
        if (! $this->ensureSector()) {
            return self::FAILURE;
        }

        $from = (string) $this->argument('from');
        $to = (string) $this->argument('to');

        if (strtotime($from) === false || strtotime($to) === false) {
            $this->error('Both dates must be valid Y-m-d values.');

            return self::FAILURE;
        }

        $company = $this->option('company') === null ? null : (int) $this->option('company');
        $apply = (bool) $this->option('apply');

        $count = $poster->backfillLegacyApplications($from, $to, $company, $apply);

        if ($count === 0) {
            $this->info('No approved legacy leave application needed a card row.');

            return self::SUCCESS;
        }

        if (! $apply) {
            $this->warn(sprintf('Dry run: %d leave-card row(s) would be written. Re-run with --apply.', $count));

            return self::SUCCESS;
        }

        $this->info(sprintf('%d leave-card row(s) written.', $count));

        return self::SUCCESS;
    }
}
