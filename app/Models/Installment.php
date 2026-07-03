<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Installment extends Model
{
    // Note: This model uses a composite primary key (plan_reference, installment_number)
    // No auto-incrementing 'id' column is needed
    public $incrementing = false;
    
    protected $fillable = [
        'plan_reference', 'installment_number', 'amount', 'due_date',
        'paid_date', 'paid_amount', 'reference_number', 'status', 'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_date' => 'date',
        'paid_date' => 'date',
    ];

    public function paymentPlan()
    {
        return $this->belongsTo(PaymentPlan::class, 'plan_reference', 'plan_reference');
    }
    
    // Mutators to ensure amounts are always stored with 2 decimal places
    public function setAmountAttribute($value)
    {
        $this->attributes['amount'] = number_format((float) $value, 2, '.', '');
    }
    
    public function setPaidAmountAttribute($value)
    {
        $this->attributes['paid_amount'] = $value ? number_format((float) $value, 2, '.', '') : null;
    }
}