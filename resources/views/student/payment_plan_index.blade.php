@extends('layouts.app')

@section('title', 'Payment Plans')
@section('page-title', 'My Payment Plans')

@section('sidebar')
<div class="nav-section">
    <div class="nav-section-title">My Account</div>
    <a href="{{ route('student.dashboard') }}" class="nav-link">
        <i class="fas fa-chart-pie"></i><span>Dashboard</span>
    </a>
    <a href="{{ route('student.payment-plan.index') }}" class="nav-link active">
        <i class="fas fa-calendar-check"></i><span>Payment Plans</span>
    </a>
</div>
@endsection

@section('content')
<div class="max-w-4xl mx-auto">
    
    @if($activeSemester && $canCreateNewPlan)
        <div class="alert alert-info" style="margin-bottom: 20px;">
            <i class="fas fa-info-circle"></i>
            A new semester ({{ $activeSemester->name }}) is active. 
            <a href="{{ route('student.courses.select') }}" class="btn btn-primary btn-sm" style="margin-left: 15px;">
                <i class="fas fa-plus"></i> Create New Payment Plan
            </a>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-list"></i> My Payment Plans</h2>
            @if($activeSemester)
                <span class="badge badge-primary">Active: {{ $activeSemester->name }}</span>
            @endif
        </div>
        <div class="card-body">
            @if($plans->isEmpty())
                <div class="text-center py-12">
                    <i class="fas fa-calendar-plus text-4xl text-gray-300 mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-600 mb-2">No Payment Plans</h3>
                    <p class="text-gray-500 mb-6">You haven't created any payment plans yet.</p>
                    @if($activeSemester && $canCreateNewPlan)
                        <a href="{{ route('student.courses.select') }}" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Create Payment Plan for {{ $activeSemester->name }}
                        </a>
                    @endif
                </div>
            @else
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Semester</th>
                                <th>Total Amount</th>
                                <th>Paid Amount</th>
                                <th>Balance</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($plans as $plan)
                                @php
                                    $paidAmount = $plan->installments->sum('paid_amount') ?? 0;
                                    $balance = $plan->total_fees - $paidAmount;
                                @endphp
                                <tr>
                                    <td>
                                        <strong>{{ $plan->semester->name ?? 'N/A' }}</strong>
                                        <br><small class="text-gray-500">{{ $plan->plan_reference }}</small>
                                    </td>
                                    <td class="font-mono">P {{ number_format($plan->total_fees, 2) }}</td>
                                    <td class="font-mono text-success">P {{ number_format($paidAmount, 2) }}</td>
                                    <td class="font-mono {{ $balance > 0 ? 'text-danger' : 'text-success' }}">
                                        P {{ number_format($balance, 2) }}
                                    </td>
                                    <td>
                                        @if($balance <= 0)
                                            <span class="badge badge-success">Completed</span>
                                        @else
                                            <span class="badge badge-warning">Active</span>
                                        @endif
                                    </td>
                                    <td>{{ $plan->created_at->format('d M Y') }}</td>
                                    <td>
                                        <div class="btn-group" style="display: flex; gap: 5px;">
                                            <a href="{{ route('student.payment-plan.show', $plan) }}" class="btn btn-primary btn-sm" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('student.payment-plan.print', $plan) }}" class="btn btn-secondary btn-sm" target="_blank" title="Print">
                                                <i class="fas fa-print"></i>
                                            </a>
                                            <a href="{{ route('student.payment-plan.download', $plan) }}" class="btn btn-success btn-sm" title="Download PDF">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        </div>
                                    </td>
                                </table>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection