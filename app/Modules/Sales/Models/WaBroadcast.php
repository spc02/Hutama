<?php

namespace App\Modules\Sales\Models;

use App\Core\Traits\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaBroadcast extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'user_id',
        'target_group',
        'target_label',
        'message',
        'sent_count',
        'failed_count',
        'recipients',
    ];

    protected $casts = [
        'sent_count' => 'integer',
        'failed_count' => 'integer',
        'recipients' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
