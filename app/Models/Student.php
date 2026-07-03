<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    protected $fillable = [
        'user_id', 'student_number', 'course_id', 'program_of_study', 'year_of_study',
        'faculty', 'department', 'study_mode', 'enrollment_date',
        'expected_graduation', 'nationality', 'id_number', 'next_of_kin_name',
        'next_of_kin_phone', 'next_of_kin_relationship', 'bank_name',
        'bank_account_number', 'bank_branch'
    ];


    protected $casts = [
        'enrollment_date' => 'date',
        'expected_graduation' => 'date'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function paymentPlans()
    {
        return $this->hasMany(PaymentPlan::class);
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
