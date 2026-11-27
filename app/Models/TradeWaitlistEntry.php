<?php

namespace App\Models;

use Database\Factories\TradeWaitlistEntryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TradeWaitlistEntry extends Model
{
    /** @use HasFactory<TradeWaitlistEntryFactory> */
    use HasFactory;

    protected $fillable = [
        'cvsae_application_id', 'academic_session_id', 'trade_id', 'offered_group_id',
        'status', 'waitlisted_at', 'offered_at', 'responded_at',
    ];

    protected function casts(): array
    {
        return ['waitlisted_at' => 'datetime', 'offered_at' => 'datetime', 'responded_at' => 'datetime'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(CvsaeApplication::class, 'cvsae_application_id');
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function trade(): BelongsTo
    {
        return $this->belongsTo(Trade::class);
    }

    public function offeredGroup(): BelongsTo
    {
        return $this->belongsTo(TradeGroup::class, 'offered_group_id');
    }
}
