<?php

namespace App\Models;

use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Student extends Authenticatable
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory;

    protected $fillable = ['registration_account_id', 'matric_no', 'password', 'password_is_phone_default'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'password_is_phone_default' => 'boolean', 'password_changed_at' => 'datetime'];
    }
}
