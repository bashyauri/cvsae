<?php

namespace App\Models;

use Database\Factories\ApplicationAllocationChangeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationAllocationChange extends Model
{
    /** @use HasFactory<ApplicationAllocationChangeFactory> */
    use HasFactory;

    protected $fillable = [
        'cvsae_application_id', 'changed_by', 'old_trade_id', 'old_trade_group_id',
        'new_trade_id', 'new_trade_group_id', 'change_type', 'reason',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(CvsaeApplication::class, 'cvsae_application_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function oldTrade(): BelongsTo
    {
        return $this->belongsTo(Trade::class, 'old_trade_id');
    }

    public function oldGroup(): BelongsTo
    {
        return $this->belongsTo(TradeGroup::class, 'old_trade_group_id');
    }

    public function newTrade(): BelongsTo
    {
        return $this->belongsTo(Trade::class, 'new_trade_id');
    }

    public function newGroup(): BelongsTo
    {
        return $this->belongsTo(TradeGroup::class, 'new_trade_group_id');
    }
}
