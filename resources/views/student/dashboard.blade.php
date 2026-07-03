@extends('layouts.app')

@section('title', 'My Dashboard')
@section('page-title', 'My Fee Dashboard')

@section('sidebar')
<div class="nav-section">
    <div class="nav-section-title">My Account</div>
    <a href="{{ route('student.dashboard') }}" class="nav-link active">
        <i class="fas fa-chart-pie"></i><span>Dashboard</span>
    </a>
    <a href="{{ route('student.payment-plan.index') }}" class="nav-link">
        <i class="fas fa-calendar-check"></i><span>Payment Plans</span>
    </a>
</div>
<div class="nav-section">
    <div class="nav-section-title">Communication</div>
    <a href="{{ route('student.messages') }}" class="nav-link">
        <i class="fas fa-comments"></i><span>Messages</span>
        @if($unreadMessages > 0)
            <span class="badge">{{ $unreadMessages }}</span>
        @endif
    </a>
</div>
@endsection

@section('content')

{{-- Notifications --}}
@foreach($notifications as $note)
<div class="alert alert-{{ in_array($note->type, ['underpayment','overpayment']) ? 'warning' : 'info' }}" style="justify-content:space-between">
    <div>
        <i class="fas fa-{{ $note->type === 'underpayment' ? 'exclamation-triangle' : 'info-circle' }} me-2"></i>
        <strong>{{ $note->title }}:</strong> {{ $note->message }}
    </div>
    <form method="POST" action="{{ route('student.notifications.read', $note) }}" style="margin:0">
        @csrf @method('PATCH')
        <button type="submit" style="background:none;border:none;cursor:pointer;color:inherit;font-size:.8rem;opacity:.7">
            <i class="fas fa-times"></i>
        </button>
    </form>
</div>
@endforeach

@if(!$semester)
    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i> No active semester at the moment. Please check back later.
    </div>
@else

{{-- Check if student already has a payment plan for active semester --}}
@php
    $hasActivePlan = \App\Models\PaymentPlan::where('student_email', Auth::user()->email)
        ->where('semester_name', $semester->name)
        ->exists();
@endphp

@if(!$hasActivePlan && $enrollments->isEmpty())
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        You haven't created a payment plan for {{ $semester->name }} yet.
        <a href="{{ route('student.courses.select') }}" class="btn btn-primary btn-sm" style="margin-left: 15px;">
            Create Payment Plan Now
        </a>
    </div>
@endif

{{-- Stat cards --}}
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-receipt"></i></div>
        <div class="stat-value">P {{ number_format($totalFees, 2) }}</div>
        <div class="stat-label">Total Semester Fees</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#e6f4ea;color:#137333"><i class="fas fa-check-circle"></i></div>
        <div class="stat-value" style="color:var(--secondary)">P {{ number_format($totalPaid, 2) }}</div>
        <div class="stat-label">Amount Paid</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:{{ $balance > 0 ? '#fce8e6' : ($balance < 0 ? '#e8f0fe' : '#e6f4ea') }};color:{{ $balance > 0 ? 'var(--danger)' : ($balance < 0 ? 'var(--primary)' : 'var(--secondary)') }}">
            <i class="fas fa-{{ $balance > 0 ? 'exclamation-circle' : ($balance < 0 ? 'arrow-circle-up' : 'check-circle') }}"></i>
        </div>
        @if($balance > 0)
            <div class="stat-value" style="color:var(--danger)">P {{ number_format($balance, 2) }}</div>
            <div class="stat-label">Outstanding Balance</div>
        @elseif($balance < 0)
            <div class="stat-value" style="color:var(--primary)">P {{ number_format(abs($balance), 2) }}</div>
            <div class="stat-label">Overpayment (Credit)</div>
        @else
            <div class="stat-value" style="color:var(--secondary)">Fully Paid</div>
            <div class="stat-label">Balance</div>
        @endif
    </div>
</div>

{{-- Progress bar --}}
@if($totalFees > 0)
<div class="card">
    <div class="card-body">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
            <span style="font-weight:600">Payment Progress — {{ $semester->name }}</span>
            <span style="color:#5f6368">{{ $paymentPct }}% paid</span>
        </div>
        <div class="progress">
            <div class="progress-bar"
                 style="width:{{ $paymentPct }}%;background:{{ $paymentPct >= 100 ? 'var(--secondary)' : ($paymentPct >= 50 ? 'var(--warning)' : 'var(--danger)') }}">
            </div>
        </div>
        <div style="display:flex;justify-content:space-between;margin-top:6px">
            <small style="color:#5f6368">P 0.00</small>
            <small style="color:#5f6368">P {{ number_format($totalFees, 2) }}</small>
        </div>
    </div>
</div>
@endif

{{-- Enrolled courses & payment history --}}
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-top:4px">

    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-book" style="margin-right:8px"></i>Enrolled Courses</h3>
            <span class="badge badge-primary">{{ $semester->name }}</span>
        </div>
        <div class="card-body" style="padding:0">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>Code</th><th>Course</th><th>Fee</th></tr>
                    </thead>
                    <tbody>
                        @forelse($enrollments as $e)
                        <tr>
                            <td><span class="badge badge-primary">{{ $e->course->course_code ?? 'N/A' }}</span></td>
                            <td>{{ $e->course->course_name ?? 'N/A' }}</td>
                            <td style="color:var(--secondary);font-weight:600">P {{ number_format($e->course->fee ?? 0, 2) }}</td>
                        </tr>
                        @empty
                            <tr><td colspan="3" style="text-align:center;color:#aaa;padding:24px">No courses enrolled for this semester.</td></tr>
                        @endforelse
                        @if($enrollments->count() > 0)
                        <tr style="background:#f8f9fa">
                            <td colspan="2" style="text-align:right;font-weight:700">Total:</td>
                            <td style="font-weight:700;color:var(--secondary)">P {{ number_format($totalFees, 2) }}</td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-history" style="margin-right:8px"></i>Payment History</h3>
        </div>
        <div class="card-body" style="padding:0">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>Date</th><th>Amount</th><th>Ref</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $p)
                        <tr>
                            <td>{{ $p->payment_date->format('d M Y') }}</td>
                            <td style="font-weight:700">P {{ number_format($p->amount, 2) }}</td>
                            <td><small style="color:#aaa">{{ $p->payment_reference }}</small></td>
                            <td>
                                <span class="badge badge-{{ $p->status === 'confirmed' ? 'success' : ($p->status === 'pending' ? 'warning' : 'danger') }}">
                                    {{ ucfirst($p->status) }}
                                </span>
                            </td>
                        </tr>
                        @empty
                            <tr><td colspan="4" style="text-align:center;color:#aaa;padding:24px">No payments recorded for this semester.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

{{-- Quick actions --}}
<div class="card" style="margin-top:4px">
    <div class="card-body" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
        <span style="font-weight:600"><i class="fas fa-bolt" style="color:var(--warning);margin-right:6px"></i>Quick Actions:</span>
        <a href="{{ route('student.payment-plan.index') }}" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-calendar-check"></i> View All Payment Plans
        </a>
        @if(!$hasActivePlan && $enrollments->isEmpty())
        <a href="{{ route('student.courses.select') }}" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Create New Payment Plan
        </a>
        @endif
        <a href="{{ route('student.messages') }}" class="btn btn-sm" style="background:#f0f2f5;color:var(--dark);border:1px solid var(--border)">
            <i class="fas fa-comments"></i> Contact Finance
        </a>
    </div>
</div>

@endif

{{-- Previous Semesters Section --}}
<div class="card" style="margin-top: 20px;">
    <div class="card-header">
        <h3><i class="fas fa-history"></i> Previous Semesters</h3>
    </div>
    <div class="card-body">
        @php
            $previousPlans = \App\Models\PaymentPlan::where('student_email', Auth::user()->email)
                ->where('semester_name', '!=', $semester?->name)
                ->with('semester')
                ->latest()
                ->get();
        @endphp
        
        @if($previousPlans->count() > 0)
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Semester</th>
                            <th>Total Fees</th>
                            <th>Amount Paid</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($previousPlans as $plan)
                            @php
                                $paid = $plan->installments->where('status', 'paid')->sum('paid_amount') ?? 0;
                                $balance = $plan->total_fees - $paid;
                            @endphp
                            <tr>
                                <td><strong>{{ $plan->semester->name ?? 'N/A' }}</strong></td>
                                <td>P {{ number_format($plan->total_fees, 2) }}</td>
                                <td>P {{ number_format($paid, 2) }}</td>
                                <td>
                                    @if($balance <= 0)
                                        <span class="badge badge-success">Completed</span>
                                    @else
                                        <span class="badge badge-warning">Balance: P {{ number_format($balance, 2) }}</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('student.payment-plan.show', $plan) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <a href="{{ route('student.payment-plan.print', $plan) }}" class="btn btn-sm btn-outline-secondary" target="_blank">
                                        <i class="fas fa-print"></i> Print
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-muted">No previous semester records found.</p>
        @endif
    </div>
</div>

@endsection