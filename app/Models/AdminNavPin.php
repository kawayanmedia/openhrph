<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * A menu entry a user pinned to the top of the admin sidebar.
 */
class AdminNavPin extends Model
{
    use BelongsToTenant;

    protected $fillable = ['company_id', 'user_id', 'item_key', 'sort_order'];

    protected $casts = ['sort_order' => 'integer'];
}
