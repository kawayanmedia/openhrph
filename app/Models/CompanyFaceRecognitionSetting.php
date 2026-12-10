<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyFaceRecognitionSetting extends Model
{
    use BelongsToTenant;
    use HasFactory;

    protected $fillable = [
        'company_id',
        'enabled',
        'driver',
        'region',
        'credentials',
        'use_default_credentials',
        'collection_prefix',
        'match_threshold',
        'liveness_enabled',
        'options',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'credentials' => 'encrypted:array',
        'use_default_credentials' => 'boolean',
        'match_threshold' => 'integer',
        'liveness_enabled' => 'boolean',
        'options' => 'array',
    ];

    protected $hidden = [
        'credentials',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
