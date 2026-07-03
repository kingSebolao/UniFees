<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PaymentPlan extends Model
{
    protected $primaryKey = 'plan_reference';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'plan_reference', 'student_email', 'semester_name',
        'number_of_installments', 'total_fees', 'installment_amount',
        'first_installment_date', 'status', 'terms_agreed',
        'signed_at', 'student_signature',
    ];

    protected $casts = [
        'total_fees' => 'decimal:2',
        'installment_amount' => 'decimal:2',
        'first_installment_date' => 'date',
        'signed_at' => 'datetime',
        'terms_agreed' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'student_email', 'email');
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class, 'semester_name', 'name');
    }

    public function installments()
    {
        return $this->hasMany(Installment::class, 'plan_reference', 'plan_reference');
    }
    
    public function payments()
    {
        return $this->hasMany(Payment::class, 'student_email', 'student_email')
            ->where('semester_name', $this->semester_name);
    }
    
    public function getTotalPaidAttribute()
    {
        return round(Payment::where('student_email', $this->student_email)
            ->where('semester_name', $this->semester_name)
            ->where('status', 'confirmed')
            ->sum('amount'), 2);
    }
    
    public function getRemainingBalanceAttribute()
    {
        return round(max(0, $this->total_fees - $this->total_paid), 2);
    }
    
    public function getIsFullyPaidAttribute()
    {
        return $this->remaining_balance <= 0;
    }
    
    public function updateStatusFromPayments()
    {
        $totalPaid = $this->total_paid;
        
        if ($this->is_fully_paid) {
            if ($this->status !== 'completed') {
                $this->update(['status' => 'completed']);
            }
        } elseif ($totalPaid > 0 && $totalPaid < $this->total_fees) {
            if ($this->status !== 'partial') {
                $this->update(['status' => 'partial']);
            }
        } elseif ($totalPaid == 0 && $this->status !== 'active') {
            $this->update(['status' => 'active']);
        }
        
        return $this;
    }

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function (PaymentPlan $plan) {
            if (empty($plan->plan_reference)) {
                $plan->plan_reference = 'PLN-' . strtoupper(Str::random(10));
            }
        });
    }
    
    public function setTotalFeesAttribute($value)
    {
        $this->attributes['total_fees'] = number_format(round((float) $value, 2, PHP_ROUND_HALF_UP), 2, '.', '');
    }
    
    public function setInstallmentAmountAttribute($value)
    {
        $this->attributes['installment_amount'] = number_format(round((float) $value, 2, PHP_ROUND_HALF_UP), 2, '.', '');
    }
}