<?php

namespace App\Livewire\Admin\Actions\Government;

use App\Jurisdictions\Philippines\Government\Services\LeaveCardPoster;
use App\Livewire\Admin\Actions\Action;
use App\Livewire\Admin\Fields\Number;
use App\Livewire\Admin\Fields\Select;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Posts the monthly or semi-monthly leave credit earning for the selected
 * employees.
 */
class PostLeaveCardEarnings extends Action
{
    public string $name = 'Post Leave Earnings';

    public string $confirmText = 'Post the leave credit earning for every selected employee?';

    public string $confirmButtonText = 'Post Earnings';

    public function fields(Request $request): array
    {
        return [
            Select::make('Month', 'month')
                ->options(collect(range(1, 12))->mapWithKeys(
                    fn (int $month): array => [$month => now()->startOfMonth()->setMonth($month)->format('F')],
                )->all())
                ->rules('required', 'integer', 'between:1,12'),

            Number::make('Year', 'year')
                ->rules('required', 'integer', 'between:1900,2999'),

            Number::make('Days per employee', 'amount')
                ->rules('required', 'numeric', 'min:0.001')
                ->default(1.25),
        ];
    }

    public function handle(Request $request, array $fields, Collection $models): mixed
    {
        $poster = app(LeaveCardPoster::class);

        $employees = $models
            ->map(fn ($model): int => (int) $model->employee_id)
            ->unique()
            ->values();

        $posted = 0;

        foreach ($employees as $employeeId) {
            if ($poster->earn($employeeId, (int) $fields['year'], (int) $fields['month'], (float) $fields['amount'])) {
                $posted++;
            }
        }

        return self::message(sprintf(
            '%d earning row(s) posted; %d employee(s) already had this period.',
            $posted,
            $employees->count() - $posted,
        ));
    }
}
