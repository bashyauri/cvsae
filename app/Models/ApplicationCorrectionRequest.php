<?php

namespace App\Models;

use Database\Factories\ApplicationCorrectionRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationCorrectionRequest extends Model
{
    /** @use HasFactory<ApplicationCorrectionRequestFactory> */
    use HasFactory;

    protected $fillable = [
        'cvsae_application_id', 'student_id', 'requested_correction', 'status',
        'reviewed_by', 'reviewer_notes', 'submitted_at', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(CvsaeApplication::class, 'cvsae_application_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
