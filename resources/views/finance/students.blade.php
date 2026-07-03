@extends('layouts.app')

@section('title', 'Student Balances')
@section('page-title', 'Student Fee Balances')

@section('sidebar')
<div class="nav-section">
    <div class="nav-section-title">Finance</div>
    <a href="{{ route('finance.dashboard') }}" class="nav-link">
        <i class="fas fa-chart-line"></i><span>Dashboard</span>
    </a>
    <a href="{{ route('finance.students') }}" class="nav-link active">
        <i class="fas fa-users"></i><span>Student Balances</span>
    </a>
</div>
<div class="nav-section">
    <div class="nav-section-title">Management</div>
    <a href="{{ route('finance.courseFees') }}" class="nav-link">
        <i class="fas fa-coins"></i><span>Course Fees</span>
    </a>
</div>
<div class="nav-section">
    <div class="nav-section-title">Communication</div>
    <a href="{{ route('finance.messages') }}" class="nav-link">
        <i class="fas fa-comments"></i><span>Messages</span>
    </a>
</div>
@endsection

@section('content')

{{-- Semester Filter --}}
<div class="card mb-4">
    <div class="card-body">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
            <div>
                <i class="fas fa-calendar-alt" style="color: var(--primary); margin-right: 10px;"></i>
                <strong>Showing balances for:</strong>
            </div>
            <form method="GET" action="{{ route('finance.students') }}" style="display: inline-block;">
                <select name="semester" class="form-control" style="width: auto; display: inline-block;" onchange="this.form.submit()">
                    @foreach($allSemesters as $sem)
                        <option value="{{ $sem->name }}" {{ $selectedSemester && $selectedSemester->name == $sem->name ? 'selected' : '' }}>
                            {{ $sem->name }} 
                            @if($sem->is_active)
                                (Active)
                            @endif
                        </option>
                    @endforeach
                </select>
                @if(request('search'))
                    <input type="hidden" name="search" value="{{ request('search') }}">
                @endif
            </form>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-users" style="margin-right:8px"></i>All Students — Fee Status</h3>
        <span class="badge badge-primary">{{ $students->total() }} students</span>
        <form method="GET" style="display:inline-block;margin-left:auto">
            <div style="display:flex;gap:8px;">
                <input type="hidden" name="semester" value="{{ $selectedSemesterName ?? '' }}">
                <input type="text" name="search" class="form-control" placeholder="Search name/email/ID..." value="{{ request('search') }}" style="width:250px;">
                <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="fas fa-search"></i></button>
            </div>
        </form>
    </div>
    <div class="card-body" style="padding:0">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Student ID</th>
                        <th>Program</th>
                        <th>Total Fees</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Plan Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $student)
                    @php 
                        $totalFees = $student->semester_total_fees ?? $student->totalFeesForSemester($selectedSemesterName ?? '');
                        $totalPaid = $student->semester_total_paid ?? $student->totalPaymentsForSemester($selectedSemesterName ?? '');
                        $balance = $totalFees - $totalPaid;
                        $planStatus = $selectedSemester ? \App\Models\PaymentPlan::where('student_email', $student->email)->where('semester_name', $selectedSemester->name)->first()?->status ?? 'none' : 'none';
                    @endphp
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px">
                                <div style="width:34px;height:34px;border-radius:50%;background:var(--primary-light);color:var(--primary);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.75rem;flex-shrink:0">
                                    {{ strtoupper(substr($student->name, 0, 2)) }}
                                </div>
                                <span style="font-weight:500;font-size:.88rem">{{ $student->name }}</span>
                            </div>
                        </td>
                        <td style="font-family:monospace;color:#5f6368;font-size:.82rem">{{ $student->student_id ?? 'N/A' }}</td>
                        <td style="color:#5f6368;font-size:.85rem">{{ $student->program->name ?? 'N/A' }}</td>
                        <td>P {{ number_format($totalFees, 2) }}</td>
                        <td style="font-weight:600;color:var(--secondary)">P {{ number_format($totalPaid, 2) }}</td>
                        <td style="font-weight:700;color:{{ $balance > 0 ? 'var(--danger)' : ($balance < 0 ? 'var(--primary)' : 'var(--secondary)') }} font-size:.88rem">
                            @if($balance < 0)
                                Credit: P {{ number_format(abs($balance), 2) }}
                            @elseif($balance > 0)
                                P {{ number_format($balance, 2) }}
                            @else
                                <span class="badge badge-success">Paid</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge badge-{{ $planStatus === 'active' ? 'success' : ($planStatus === 'completed' ? 'secondary' : 'warning') }}">
                                {{ ucfirst($planStatus) }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" style="text-align:center;color:#aaa;padding:32px">
                            No students found{{ request('search') ? ' for "' . request('search') . '"' : '' }}.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="padding:16px 20px">{{ $students->appends(request()->query())->links() }}</div>
    </div>
</div>

@endsection