<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * An employee request for a certificate of employment or compensation.
 */
class EmploymentCertificateRequest extends Model
{
    use BelongsToTenant;
    use SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const TYPE_COE = 'coe';

    public const TYPE_COE_WITH_COMPENSATION = 'coe_with_compensation';

    public const TYPE_COMPENSATION = 'compensation';

    /**
     * @var array<string, string>
     */
    public const TYPES = [
        self::TYPE_COE => 'Certificate of Employment',
        self::TYPE_COE_WITH_COMPENSATION => 'Certificate of Employment with Compensation',
        self::TYPE_COMPENSATION => 'Certificate of Compensation',
    ];

    protected $fillable = [
        'company_id',
        'employee_id',
        'requested_by',
        'type',
        'purpose',
        'status',
        'notes',
        'decided_by',
        'decided_at',
        'rejection_reason',
        'certificate_number',
        'issued_at',
    ];

    protected $casts = [
        'decided_at' => 'datetime',
        'issued_at' => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', self::STATUS_PENDING);
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst(str_replace('_', ' ', (string) $this->type));
    }

    public function statusLabel(): string
    {
        return ucfirst((string) $this->status);
    }
}
