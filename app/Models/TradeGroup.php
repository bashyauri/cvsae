<?php

namespace App\Models;

use Database\Factories\TradeGroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TradeGroup extends Model
{
    /** @use HasFactory<TradeGroupFactory> */
    use HasFactory;

    protected $fillable = ['academic_session_id', 'trade_id', 'code', 'day_of_week', 'period', 'capacity'];

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function trade(): BelongsTo
    {
        return $this->belongsTo(Trade::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(CvsaeApplication::class);
    }
}
