<?php

namespace App\Models;

use Database\Factories\TradeCapacityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TradeCapacity extends Model
{
    /** @use HasFactory<TradeCapacityFactory> */
    use HasFactory;

    protected $fillable = ['academic_session_id', 'trade_id', 'capacity', 'created_by', 'updated_by'];

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function trade(): BelongsTo
    {
        return $this->belongsTo(Trade::class);
    }

    public function changes(): HasMany
    {
        return $this->hasMany(TradeCapacityChange::class);
    }
}
