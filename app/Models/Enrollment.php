<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    public $incrementing = false;

    protected $fillable = [
        'student_email', 'course_code', 'semester_name',
        'status', 'enrollment_date', 'drop_date', 'grade',
    ];

    protected $casts = [
        'enrollment_date' => 'date',
        'drop_date' => 'date',
    ];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_email', 'email');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'student_email', 'email');
    }

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_code', 'course_code');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_name', 'name');
    }
}