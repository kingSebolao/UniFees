<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Program extends Model
{
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'code', 'faculty_code', 'name', 'level', 'duration_years',
        'description', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function faculty()
    {
        return $this->belongsTo(Faculty::class, 'faculty_code', 'code');
    }

    public function courses()
    {
        return $this->hasMany(Course::class, 'program_code', 'code');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'program_code', 'code');
    }
}