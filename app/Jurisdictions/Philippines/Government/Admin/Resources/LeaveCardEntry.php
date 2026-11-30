<?php

namespace App\Jurisdictions\Philippines\Government\Admin\Resources;

use App\Jurisdictions\Philippines\Government\Models\LeaveCardEntry as LeaveCardEntryModel;
use App\Livewire\Admin\Actions\Government\PostLeaveCardEarnings;
use App\Livewire\Admin\Actions\Government\PrintLeaveCardForm;
use App\Livewire\Admin\Fields\BelongsTo;
use App\Livewire\Admin\Fields\Boolean;
use App\Livewire\Admin\Fields\Date;
use App\Livewire\Admin\Fields\ID;
use App\Livewire\Admin\Fields\Number;
use App\Livewire\Admin\Fields\Text;
use App\Livewire\Admin\Resource;
use App\Models\Employee as EmployeeModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * The CSC leave card ledger: earnings, absences and the monthly undertime row.
 *
 * Rows are written by the leave approval flow, payroll processing and the
 * leave-card repair commands, so this screen is the ledger view rather than a
 * spreadsheet. Corrections are made by deleting a row and re-posting it.
 */
class LeaveCardEntry extends Resource
{
    public static string $model = LeaveCardEntryModel::class;

    public static string $title = 'particulars';

    public static int $priority = 25;

    public static string $group = 'Government';

    public static ?string $sector = 'Government';

    public static ?string $jurisdiction = 'PH';

    public static array $with = ['employee'];

    public static array $search = ['particulars', 'action_take'];

    public static function label(): string
    {
        return 'Leave Card Entry';
    }

    public static function indexQuery(Builder $query): Builder
    {
        return $query->orderBy('employee_id')->orderBy('date')->orderBy('id');
    }

    public function fields(Request $request): array
    {
        return [
            ID::make()->sortable(),

            BelongsTo::make('Employee', 'employee')
                ->options(EmployeeModel::employeeList())
                ->searchable()
                ->rules('required'),

            Date::make('Date')->sortable(),
            Date::make('Period', 'period')->hideFromIndex(),
            Text::make('Particulars', 'particulars')->rules('nullable', 'max:128'),
            Text::make('Action Taken', 'action_take')->rules('nullable', 'max:32'),

            Number::make('VL Earned', 'v_earned')->step(0.001)->rules('nullable', 'numeric'),
            Number::make('SL Earned', 's_earned')->step(0.001)->rules('nullable', 'numeric'),
            Number::make('VL Absence', 'v_abs')->step(0.001)->rules('nullable', 'numeric'),
            Number::make('SL Absence', 's_abs')->step(0.001)->rules('nullable', 'numeric'),
            Number::make('Absence W/O Pay', 'v_abs_wop')->step(0.001)->rules('nullable', 'numeric'),
            Number::make('VL Balance', 'v_balance')->step(0.001)->rules('nullable', 'numeric'),
            Number::make('SL Balance', 's_balance')->step(0.001)->rules('nullable', 'numeric'),

            Boolean::make('Enabled', 'enabled'),
        ];
    }

    public function title(): string
    {
        return trim(sprintf(
            '%s %s',
            (string) ($this->resource?->particulars ?? ''),
            (string) ($this->resource?->action_take ?? ''),
        ));
    }

    public function actions(Request $request): array
    {
        return [
            new PostLeaveCardEarnings,
            new PrintLeaveCardForm,
        ];
    }

    public static function canCreateResource(): bool
    {
        return false;
    }

    public static function authorizedToCreate(): ?bool
    {
        return false;
    }

    public static function authorizedToUpdate(Model $model): ?bool
    {
        return false;
    }

    public static function authorizedToDelete(Model $model): ?bool
    {
        return false;
    }
}
