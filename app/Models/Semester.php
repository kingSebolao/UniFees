<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Semester extends Model
{
    protected $primaryKey = 'name';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'name', 'academic_year', 'semester', 'start_date',
        'end_date', 'registration_deadline', 'payment_deadline', 'is_active',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'registration_deadline' => 'date',
        'payment_deadline' => 'date',
        'is_active' => 'boolean',
    ];

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class, 'semester_name', 'name');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'semester_name', 'name');
    }

    public function paymentPlans()
    {
        return $this->hasMany(PaymentPlan::class, 'semester_name', 'name');
    }

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'course_semester', 'semester_name', 'course_code')
                    ->withPivot('is_open', 'max_capacity')
                    ->withTimestamps();
    }

    public static function getActive()
    {
        return self::where('is_active', true)->first();
    }
}