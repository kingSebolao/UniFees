<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $primaryKey = 'email';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'name', 'email', 'password', 'role', 'status',
        'student_id', 'phone', 'current_level', 'program_code',
        'email_verified_at', 'reset_token', 'reset_token_expires_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'reset_token_expires_at' => 'datetime',
    ];

    public function program()
    {
        return $this->belongsTo(Program::class, 'program_code', 'code');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class, 'student_email', 'email');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'student_email', 'email');
    }

    public function paymentPlans()
    {
        return $this->hasMany(PaymentPlan::class, 'student_email', 'email');
    }

    public function sentMessages()
    {
        return $this->hasMany(Message::class, 'sender_email', 'email');
    }

    public function receivedMessages()
    {
        return $this->hasMany(Message::class, 'receiver_email', 'email');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class, 'user_email', 'email');
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class, 'actor_email', 'email');
    }

    public function totalFeesForSemester($semesterName): float
    {
        $total = 0;
        $enrollments = $this->enrollments()
            ->where('semester_name', $semesterName)
            ->with('course')
            ->get();
        
        foreach ($enrollments as $enrollment) {
            if ($enrollment->course) {
                $total += (float) $enrollment->course->fee;
            }
        }
        
        return round($total, 2, PHP_ROUND_HALF_UP);
    }

    public function totalPaymentsForSemester($semesterName): float
    {
        $total = (float) $this->payments()
            ->where('semester_name', $semesterName)
            ->where('status', 'confirmed')
            ->sum('amount');
        
        return round($total, 2, PHP_ROUND_HALF_UP);
    }

    public function balanceForSemester($semesterName): float
    {
        $balance = $this->totalFeesForSemester($semesterName) - $this->totalPaymentsForSemester($semesterName);
        return round(max(0, $balance), 2, PHP_ROUND_HALF_UP);
    }

    public function getAvailableCoursesForSemester($semesterName = null)
    {
        $query = Course::where('is_active', true);

        if ($semesterName) {
            $enrolled = Enrollment::where('student_email', $this->email)
                ->where('semester_name', $semesterName)
                ->pluck('course_code');
            
            $query->whereNotIn('course_code', $enrolled);
            
            $query->whereHas('semesters', function($q) use ($semesterName) {
                $q->where('semester_name', $semesterName)
                  ->where('course_semester.is_open', true);
            });
        }

        return $query->get();
    }

    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isFinance(): bool { return $this->role === 'finance'; }
    public function isStudent(): bool { return $this->role === 'student'; }
    public function isActive(): bool { return $this->status === 'active'; }

    public function getLevelTextAttribute()
    {
        $levels = [
            '100' => 'First Year', '200' => 'Second Year', '300' => 'Third Year',
            '400' => 'Fourth Year', '500' => 'Fifth Year',
        ];
        return $levels[$this->current_level] ?? 'Unknown';
    }
}