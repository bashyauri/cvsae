<?php

namespace App\Models;

use Database\Factories\TradeCapacityChangeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TradeCapacityChange extends Model
{
    /** @use HasFactory<TradeCapacityChangeFactory> */
    use HasFactory;

    protected $fillable = ['trade_capacity_id', 'changed_by', 'old_capacity', 'new_capacity', 'reason'];

    public function capacity(): BelongsTo
    {
        return $this->belongsTo(TradeCapacity::class, 'trade_capacity_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
