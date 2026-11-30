<?php

namespace App\Jurisdictions\Philippines\Government\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Employee;
use App\Models\Leave;
use App\Scopes\FilterScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One row of the CSC leave card ledger (`leave_card`).
 *
 * Earnings arrive monthly or semi-monthly, absences arrive from an approved
 * leave application, and the monthly undertime row (particulars starting with
 * "UT") records the late and undertime minutes payroll charged.
 */
class LeaveCardEntry extends Model
{
    use BelongsToTenant;
    use FilterScope;
    use SoftDeletes;

    protected $table = 'leave_card';

    protected $fillable = [
        'company_id',
        'employee_id',
        'particulars',
        'action_take',
        'date',
        'period',
        'v_earned',
        's_earned',
        'v_abs',
        's_abs',
        'v_abs_wop',
        'v_balance',
        's_balance',
        'enabled',
        'leave_type_id',
        'special_priv_id',
        'max_leave_date',
        'manual_log_id',
        'pass_slip_date',
    ];

    protected $casts = [
        'date' => 'date',
        'period' => 'date',
        'max_leave_date' => 'date',
        'pass_slip_date' => 'date',
        'v_earned' => 'decimal:3',
        's_earned' => 'decimal:3',
        'v_abs' => 'decimal:3',
        's_abs' => 'decimal:3',
        'v_abs_wop' => 'decimal:3',
        'v_balance' => 'decimal:3',
        's_balance' => 'decimal:3',
        'enabled' => 'boolean',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType()
    {
        return $this->belongsTo(Leave::class, 'leave_type_id');
    }

    public function isUndertime(): bool
    {
        return str_starts_with((string) $this->particulars, 'UT');
    }
}
