<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminStaff extends Model
{
    protected $table = 'admin_staff';

    protected $fillable = [
        'user_id', 'staff_number', 'department', 'position',
        'employment_date', 'employment_type', 'qualification',
        'office_location', 'extension_number', 'supervisor'
    ];

    protected $casts = [
        'employment_date' => 'date'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getFullNameAttribute()
    {
        return $this->user->name;
    }

    public function getEmailAttribute()
    {
        return $this->user->email;
    }
}