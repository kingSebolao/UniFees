<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $primaryKey = 'payment_reference';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'payment_reference', 'student_email', 'semester_name',
        'recorded_by', 'amount', 'payment_date', 'payment_method',
        'notes', 'status',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'student_email', 'email');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_name', 'name');
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by', 'email');
    }
    
    public function setAmountAttribute($value)
    {
        $this->attributes['amount'] = number_format(round((float) $value, 2, PHP_ROUND_HALF_UP), 2, '.', '');
    }
    
    protected static function booted()
    {
        static::created(function ($payment) {
            if ($payment->status === 'confirmed') {
                $plan = PaymentPlan::where('student_email', $payment->student_email)
                    ->where('semester_name', $payment->semester_name)
                    ->first();
                if ($plan) {
                    $plan->updateStatusFromPayments();
                }
            }
        });
        
        static::updated(function ($payment) {
            if ($payment->status === 'confirmed') {
                $plan = PaymentPlan::where('student_email', $payment->student_email)
                    ->where('semester_name', $payment->semester_name)
                    ->first();
                if ($plan) {
                    $plan->updateStatusFromPayments();
                }
            }
        });
    }
}