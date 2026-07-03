@extends('layouts.app')

@section('title', $student->name . ' - Details')
@section('page-title', $student->name . ' Details')

@section('content')
<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-body text-center">
                <div style="width:80px;height:80px;border-radius:50%;background:var(--primary-light);color:var(--primary);margin:0 auto 16px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.4rem">
                    {{ strtoupper(substr($student->name, 0, 2)) }}
                </div>
                <h4>{{ $student->name }}</h4>
                <p style="color:#5f6368;margin-bottom:8px">{{ $student->email }}</p>
                @if($student->student)
                    <p style="color:#5f6368;margin-bottom:12px">{{ $student->student->student_id }}</p>
                @endif
                <span class="badge badge-{{ $student->status === 'active' ? 'success' : 'warning' }}">{{ ucfirst($student->status) }}</span>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5>Current Semester Summary {{ $activeSemester?->name ?? '' }}</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col">
                        <div style="font-size:1.4rem;font-weight:700;color:var(--secondary)">P {{ number_format($totalFees, 2) }}</div>
                        <small>Total Fees</small>
                    </div>
                    <div class="col">
                        <div style="font-size:1.4rem;font-weight:700;color:var(--success)">P {{ number_format($totalPaid, 2) }}</div>
                        <small>Paid</small>
                    </div>
                    <div class="col">
                        <div style="font-size:1.4rem;font-weight:700;color:{{ $balance > 0 ? 'var(--danger)' : 'var(--success)' }}">
                            P {{ number_format($balance, 2) }}
                        </div>
                        <small>Balance</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if($paymentPlan)
<div class="card mt-4">
    <div class="card-header">
        <h5>Payment Plan #{{ $paymentPlan->id }}</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <p><strong>Total Amount:</strong> P {{ number_format($paymentPlan->total_amount, 2) }}</p>
                <p><strong>Installments:</strong> {{ $paymentPlan->installments }}</p>
                <p><strong>Status:</strong> <span class="badge badge-{{ $paymentPlan->status === 'active' ? 'success' : 'warning' }}">{{ ucfirst($paymentPlan->status) }}</span></p>
            </div>
            <div class="col-md-6">
                <h6>Installments</h6>
                <div style="max-height:200px;overflow-y:auto">
                    @foreach($paymentPlan->installments as $installment)
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span>Installment {{ $installment->installment_number }}</span>
                        <span>
                            P {{ number_format($installment->amount, 2) }}
                            <span class="badge badge-{{ $installment->status === 'paid' ? 'success' : 'warning' }}">
                                {{ ucfirst($installment->status) }}
                            </span>
                        </span>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endif

<div class="row mt-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h6>Enrollments</h6>
            </div>
            <div class="card-body">
                @forelse($enrollments as $enrollment)
                <div class="d-flex justify-content-between py-2">
                    <span>{{ $enrollment->course->course_code }} - {{ $enrollment->course->course_name }}</span>
                    <span>P {{ number_format($enrollment->course->fee, 2) }}</span>
                </div>
                @empty
                <p class="text-muted">No enrollments</p>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h6>Recent Payments</h6>
            </div>
            <div class="card-body">
                @forelse($payments->take(5) as $payment)
                <div class="d-flex justify-content-between py-1 small">
                    <span>{{ $payment->payment_reference }}</span>
                    <span>P {{ number_format($payment->amount, 2) }}</span>
                </div>
                @empty
                <p class="text-muted small">No payments</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

@endsection
