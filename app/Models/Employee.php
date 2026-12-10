<?php

namespace App\Models;

use App\Jurisdictions\Philippines\Government\Models\Concerns\HasPersonalDataSheet;
use App\Models\Concerns\BelongsToTenant;
use App\Scopes\FilterScope;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Employee extends Model implements HasMedia
{
    use BelongsToTenant;
    use FilterScope;
    use HasFactory;
    use HasPersonalDataSheet;
    use InteractsWithMedia;

    const PAYMENT_TYPE_MONTHLY = 'monthly';

    const PAYMENT_TYPE_DAILY = 'daily';

    const PAYMENT_TYPE_MONTHLY_TEXT = 'Monthly Paid';

    const PAYMENT_TYPE_DAILY_TEXT = 'Daily Paid';

    const REGULAR_PERMANENT = 1;

    const CASUAL = 2;

    const CONTRACT_SERVICE = 3;

    const JOB_ORDER = 4;

    const ELECTED_OFFICIAL = 5;

    const TEMPORARY = 6;

    const CONTRACTUAL_PLANTILLA = 7;

    public const LIFECYCLE_APPLICANT = 'applicant';

    public const LIFECYCLE_PRE_HIRE = 'pre_hire';

    public const LIFECYCLE_ACTIVE = 'active';

    public const LIFECYCLE_ON_LEAVE = 'on_leave';

    public const LIFECYCLE_SEPARATED = 'separated';

    public const LIFECYCLE_ARCHIVED = 'archived';

    protected $fillable = [
        'company_id',
        'employee_number',
        'office_id',
        'department_id',
        'last_name',
        'first_name',
        'middle_name',
        'position',
        'biometric_id',
        'basic_salary',
        'daily_rate',
        'tin_number',
        'sss_number',
        'gsis_number',
        'salary_grade',
        'step',
        'item_number',
        'philhealth_number',
        'hdmf_number',
        'is_minimum_wage',
        'region',
        'industry',
        'bank_id',
        'bank_account_name',
        'bank_account_number',
        'bank_branch',
        'pay_mode',
        'organization_unit_id',
        'location_id',
        'cost_center_id',
        'lifecycle_status',
        'position_id',
        'employment_type_id',
        'date_hired',
        'res_address',
        'emergency_contact',
        'emergency_contact_no',
    ];

    protected $appends = ['fullname', 'office_name'];

    protected $casts = [
        'date_hired' => 'date',
        'date_resigned' => 'date',
    ];

    public static function employeeList()
    {
        $employees = [];
        foreach (static::lazy() as $employee) {
            $employees[$employee->id] = $employee->fullname;
        }

        return $employees;
    }

    /**
     * The "booted" method of the model.
     *
     * @return void
     */
    protected static function booted()
    {

        static::created(function (Employee $model) {
            set_current_timestamp($model);
        });
    }

    /**
     * @return HasMany<EmployeeIdentifier, self>
     */
    public function identifiers(): HasMany
    {
        return $this->hasMany(EmployeeIdentifier::class);
    }

    public function faceProfile(): HasOne
    {
        return $this->hasOne(EmployeeFaceProfile::class);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(130)
            ->height(130);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('main')->singleFile();
        $this->addMediaCollection('my_multi_collection');
    }

    public function user()
    {
        return $this->hasOne(User::class);
    }

    public function immediateHead()
    {
        return $this->belongsTo(ImmediateHead::class, 'immediate_head_employee_id');
    }

    public function office()
    {
        return $this->belongsTo(Office::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function organizationUnit()
    {
        return $this->belongsTo(OrganizationUnit::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function costCenter()
    {
        return $this->belongsTo(CostCenter::class);
    }

    public function positionAssignments()
    {
        return $this->hasMany(PositionAssignment::class);
    }

    public function currentPositionAssignment()
    {
        return $this->hasOne(PositionAssignment::class)->current()->latestOfMany('effective_from');
    }

    public function reportingRelationships()
    {
        return $this->hasMany(ReportingRelationship::class);
    }

    public function directReports()
    {
        return $this->hasMany(ReportingRelationship::class, 'supervisor_employee_id');
    }

    public function employmentChanges()
    {
        return $this->hasMany(EmploymentChange::class);
    }

    public function documents()
    {
        return $this->morphMany(Document::class, 'owner');
    }

    public function employments()
    {
        return $this->hasMany(Employment::class);
    }

    public function activeEmployment()
    {
        return $this->hasOne(Employment::class)->where('status', Employment::STATUS_ACTIVE)->latestOfMany('start_date');
    }

    public function separationCases()
    {
        return $this->hasMany(SeparationCase::class);
    }

    public function onboardingChecklists()
    {
        return $this->hasMany(OnboardingChecklist::class);
    }

    public function performanceGoals()
    {
        return $this->hasMany(PerformanceGoal::class);
    }

    public function performanceReviews()
    {
        return $this->hasMany(PerformanceReview::class);
    }

    public function developmentPlans()
    {
        return $this->hasMany(DevelopmentPlan::class);
    }

    public function trainingEnrollments()
    {
        return $this->hasMany(TrainingEnrollment::class);
    }

    public function certifications()
    {
        return $this->hasMany(EmployeeCertification::class);
    }

    public function employmentType()
    {
        return $this->belongsTo(EmploymentType::class);
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    public function payrollGroup()
    {
        return $this->belongsTo(PayrollGroup::class);
    }

    /**
     * The employee's payroll disbursement bank account.
     */
    public function bank()
    {
        return $this->belongsTo(CompanyBank::class, 'bank_id');
    }

    public function schedule()
    {
        return $this->belongsTo(Schedule::class);
    }

    public function compensations()
    {
        return $this->hasMany(EmployeeCompensation::class);
    }

    /**
     * @return HasMany<EmployeeCompensation, $this>
     */
    public function allowances()
    {
        return $this->compensationsOfGroup(Compensation::GROUP_ALLOWANCE);
    }

    /**
     * @return HasMany<EmployeeCompensation, $this>
     */
    public function bonuses()
    {
        return $this->compensationsOfGroup(Compensation::GROUP_BONUS);
    }

    /**
     * @return HasMany<EmployeeCompensation, $this>
     */
    public function commissions()
    {
        return $this->compensationsOfGroup(Compensation::GROUP_COMMISSION);
    }

    public function deductions()
    {
        return $this->hasMany(EmployeeDeduction::class);
    }

    public function loans()
    {
        return $this->hasMany(EmployeeLoan::class);
    }

    public function activeLoans()
    {
        return $this->hasMany(EmployeeLoan::class)->where('is_active', true);
    }

    public function certificates()
    {
        return $this->hasMany(EmployeeCertificate::class);
    }

    public function employmentCertificateRequests()
    {
        return $this->hasMany(EmploymentCertificateRequest::class);
    }

    public function trainings()
    {
        return $this->hasMany(EmployeeTraining::class);
    }

    public function timesheets()
    {
        return $this->hasMany(Timesheet::class);
    }

    public function scopeByMultipleIds($query, $employeeIds = null)
    {
        if ($employeeIds) {
            return $query->whereIn('id', $employeeIds);
        }
    }

    public function scopeById($query, $employeeId = null)
    {
        if ($employeeId) {
            return $query->where('id', $employeeId);
        }
    }

    public function scopeByOfficeId($query, $officeId = null)
    {
        if ($officeId) {
            return $query->where('office_id', $officeId);
        }
    }

    public function scopeByOfficeIds($query, $officeIds = null)
    {
        if (! empty($officeIds)) {
            return $query->whereIn('office_id', $officeIds);
        }
    }

    public function basicSalary(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value / 100,
            set: fn ($value) => $value * 100
        );
    }

    public function dailyRate(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value / 100,
            set: fn ($value) => $value * 100
        );
    }

    public function hourlyRate(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value / 100,
            set: fn ($value) => $value * 100
        );
    }

    public function totalVacationLeave(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value / 100,
            set: fn ($value) => $value * 100
        );
    }

    public function totalSickLeave(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value / 100,
            set: fn ($value) => $value * 100
        );
    }

    public function totalPersonalLeave(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value / 100,
            set: fn ($value) => $value * 100
        );
    }

    public function allowance(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value / 100,
            set: fn ($value) => $value * 100
        );
    }

    public function incentive(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value / 100,
            set: fn ($value) => $value * 100
        );
    }

    public function getDailyRateFormatAttribute()
    {
        if ($this->payment_type == static::PAYMENT_TYPE_MONTHLY) {
            return $this->daily_rate;
        }

        return $this->basic_salary;
    }

    public function statuses($status = null, $stringFirst = false)
    {
        $statuses = [
            static::REGULAR_PERMANENT => 'Permanent',
            static::CASUAL => 'Casual',
            static::CONTRACT_SERVICE => 'Contract of Service',
            static::JOB_ORDER => 'Job Order',
            static::ELECTED_OFFICIAL => 'Elected Official',
            static::TEMPORARY => 'Temporary',
            static::CONTRACTUAL_PLANTILLA => 'Contractual Plantilla',
        ];

        if ($stringFirst) {
            $statuses = [
                'Permanent' => static::REGULAR_PERMANENT,
                'Casual' => static::CASUAL,
                'Contract of Service' => static::CONTRACT_SERVICE,
                'Job Order' => static::JOB_ORDER,
                'Elected Official' => static::ELECTED_OFFICIAL,
                'Temporary' => static::TEMPORARY,
                'Contractual Plantilla' => static::REGULAR_PERMANENT,
            ];
        }

        if ($status == null) {
            return collect($statuses);
        }

        return $statuses[$status];
    }

    public function getEmploymentStatusFormatAttribute()
    {
        return $this->employmentType?->name;

        return $this->statuses($this->employment_status);
    }

    public function getImageAttribute()
    {
        return request()->root() . '/avatar.png';
    }

    public function getFullnameAttribute()
    {
        return $this->last_name . ', ' . $this->first_name;

        return $this->first_name . ' ' . $this->last_name;
    }

    public function getOfficeNameAttribute()
    {
        return $this->office?->name;
    }

    public function getAllowTimesheetEditAttribute()
    {
        // If employee is not active then return
        if (in_array($this->employmentType?->name, ['Resigned', 'Suspended', 'Terminated'])) {
            return false;
        }

        return true;
    }

    private function compensationsOfGroup(string $group)
    {
        $relation = $this->hasMany(EmployeeCompensation::class);

        $relation->whereHas(
            'compensation',
            fn ($query) => $query->where('group', $group),
        );

        return $relation;
    }
}
