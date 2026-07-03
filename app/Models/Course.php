<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $primaryKey = 'course_code';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'course_code', 'course_name', 'description', 'credits',
        'department', 'faculty_code', 'program_code', 'level', 'fee', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'fee' => 'decimal:2',
    ];

    public function faculty()
    {
        return $this->belongsTo(Faculty::class, 'faculty_code', 'code');
    }

    public function program()
    {
        return $this->belongsTo(Program::class, 'program_code', 'code');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class, 'course_code', 'course_code');
    }

    public function semesters()
    {
        return $this->belongsToMany(Semester::class, 'course_semester', 'course_code', 'semester_name')
                    ->withPivot('is_open', 'max_capacity')
                    ->withTimestamps();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByFaculty($query, $facultyCode)
    {
        return $query->where('faculty_code', $facultyCode);
    }

    public function scopeByProgram($query, $programCode)
    {
        return $query->where(function($q) use ($programCode) {
            $q->where('program_code', $programCode)
              ->orWhereNull('program_code');
        });
    }

    public function scopeByLevel($query, $level)
    {
        return $query->where('level', $level);
    }
}