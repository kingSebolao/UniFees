<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceStaff extends Model
{
    protected $table = 'finance_staff';

    protected $fillable = [
        'user_id', 'staff_number', 'section', 'position',
        'employment_date', 'employment_type', 'qualification',
        'office_location', 'extension_number', 'supervisor',
        'transaction_limit'
    ];

    protected $casts = [
        'employment_date' => 'date',
        'transaction_limit' => 'decimal:2'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function recordedPayments()
    {
        return $this->hasMany(Payment::class, 'recorded_by', 'user_id');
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