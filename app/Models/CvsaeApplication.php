<?php

namespace App\Models;

use Database\Factories\CvsaeApplicationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CvsaeApplication extends Model
{
    public const APPLICATION_TYPES = [
        'nd_hnd_nce' => 'ND, HND, NCE',
        'dp' => 'Diploma (DP)',
        'spillover' => 'Spillover',
    ];

    /** @use HasFactory<CvsaeApplicationFactory> */
    use HasFactory;

    protected $fillable = [
        'application_reference', 'academic_session_id', 'registration_account_id', 'matric_no', 'application_type',
        'surname', 'other_names', 'department', 'level', 'sex', 'date_of_birth', 'phone_number', 'email',
        'student_programme', 'first_choice_trade_id', 'second_choice_trade_id', 'fallback_trade_id', 'waitlist_trade_id', 'carry_over_trade',
        'passport_filename', 'uploaded_passport_path', 'status', 'allocated_trade_id', 'trade_group_id', 'coordinator_verified_by',
        'coordinator_name', 'coordinator_verified_at', 'allocated_by', 'student_acknowledged_at', 'submitted_at',
        'allocated_at', 'staff_notes',
    ];

    protected function casts(): array
    {
        return ['coordinator_verified_at' => 'datetime', 'student_acknowledged_at' => 'datetime', 'submitted_at' => 'datetime', 'allocated_at' => 'datetime'];
    }

    public function applicationTypeLabel(): string
    {
        return self::APPLICATION_TYPES[$this->application_type] ?? $this->application_type;
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function allocatedTrade(): BelongsTo
    {
        return $this->belongsTo(Trade::class, 'allocated_trade_id');
    }

    public function firstChoiceTrade(): BelongsTo
    {
        return $this->belongsTo(Trade::class, 'first_choice_trade_id');
    }

    public function secondChoiceTrade(): BelongsTo
    {
        return $this->belongsTo(Trade::class, 'second_choice_trade_id');
    }

    public function fallbackTrade(): BelongsTo
    {
        return $this->belongsTo(Trade::class, 'fallback_trade_id');
    }

    public function tradeGroup(): BelongsTo
    {
        return $this->belongsTo(TradeGroup::class);
    }

    public function waitlistTrade(): BelongsTo
    {
        return $this->belongsTo(Trade::class, 'waitlist_trade_id');
    }

    public function waitlistEntries(): HasMany
    {
        return $this->hasMany(TradeWaitlistEntry::class, 'cvsae_application_id');
    }

    public function correctionRequests(): HasMany
    {
        return $this->hasMany(ApplicationCorrectionRequest::class, 'cvsae_application_id');
    }

    public function allocationChanges(): HasMany
    {
        return $this->hasMany(ApplicationAllocationChange::class, 'cvsae_application_id')->latest();
    }
}
