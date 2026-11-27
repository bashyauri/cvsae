<?php

namespace App\Models;

use Database\Factories\TradeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trade extends Model
{
    /** @use HasFactory<TradeFactory> */
    use HasFactory;

    protected $fillable = ['name', 'slug', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function capacities(): HasMany
    {
        return $this->hasMany(TradeCapacity::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(TradeGroup::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(CvsaeApplication::class, 'allocated_trade_id');
    }
}
