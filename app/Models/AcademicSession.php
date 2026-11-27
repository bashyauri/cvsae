<?php

namespace App\Models;

use Database\Factories\AcademicSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicSession extends Model
{
    /** @use HasFactory<AcademicSessionFactory> */
    use HasFactory;

    protected $fillable = ['name', 'is_active', 'application_opens_at', 'application_closes_at'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'application_opens_at' => 'datetime', 'application_closes_at' => 'datetime'];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(CvsaeApplication::class);
    }

    public function capacities(): HasMany
    {
        return $this->hasMany(TradeCapacity::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(TradeGroup::class);
    }
}
