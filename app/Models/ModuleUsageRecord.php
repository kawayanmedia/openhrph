<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * The last time a company touched an optional HR module.
 */
class ModuleUsageRecord extends Model
{
    use BelongsToTenant;

    protected $table = 'module_usage';

    protected $fillable = ['company_id', 'module', 'last_used_at', 'hit_count'];

    protected $casts = [
        'last_used_at' => 'datetime',
        'hit_count' => 'integer',
    ];
}
