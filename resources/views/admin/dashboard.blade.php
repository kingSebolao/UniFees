@extends('layouts.app')

@section('title', 'Admin Dashboard')
@section('page-title', 'Admin Dashboard')

@section('sidebar')
    @include('admin.sidebar')
@endsection

@section('content')

{{-- Stats --}}
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-user-graduate"></i></div>
        <div class="stat-value">{{ $activeStudents ?? 0 }}</div>
        <div class="stat-label">Active Students</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-user-clock"></i></div>
        <div class="stat-value">{{ $pendingCount ?? 0 }}</div>
        <div class="stat-label">Pending Approvals</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
        <div class="stat-value">P {{ number_format($collectedThisSemester ?? 0, 2) }}</div>
        <div class="stat-label">Collected This Semester</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-exclamation-circle"></i></div>
        <div class="stat-value">P {{ number_format($totalOutstanding ?? 0, 2) }}</div>
        <div class="stat-label">Total Outstanding</div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">

    {{-- Pending registrations --}}
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-user-clock" style="margin-right:8px"></i>Pending Registrations</h3>
            <a href="{{ route('admin.pending') }}" class="btn btn-outline-primary btn-sm">View All</a>
        </div>
        <div class="card-body" style="padding:0">

@forelse($pendingUsers as $u)
            <div style="padding:14px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;gap:10px">
                <div style="display:flex;align-items:center;gap:10px">
                    <div style="width:34px;height:34px;border-radius:50%;background:var(--primary-light);color:var(--primary);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.75rem">
                        {{ strtoupper(substr($u->name, 0, 2)) }}
                    </div>
                    <div>
                        <div style="font-weight:500;font-size:.88rem">{{ $u->name }}</div>
                        <div style="color:#aaa;font-size:.75rem">{{ $u->student_id }} · {{ $u->created_at->diffForHumans() }}</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.users.approve', $u) }}" style="margin:0">
                    @csrf
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="fas fa-check"></i> Approve
                    </button>
                </form>
            </div>
            @empty
            <div style="text-align:center;color:#aaa;padding:24px">No pending registrations.</div>
            @endforelse
        </div>
    </div>

    {{-- Recent activity --}}
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-history" style="margin-right:8px"></i>Recent Activity</h3>
            <a href="{{ route('admin.logs') }}" class="btn btn-outline-primary btn-sm">View All</a>
        </div>
        <div class="card-body" style="padding:0">
@forelse($recentActivity as $log)
            <div style="padding:12px 20px;border-bottom:1px solid var(--border)">
                <div style="display:flex;justify-content:space-between;margin-bottom:3px">
<span class="badge badge-primary" style="font-size:.7rem">{{ $log->action ?? 'activity' }}</span>
                    <small style="color:#aaa">{{ $log->created_at->diffForHumans() }}</small>
                </div>
                <div style="font-size:.82rem;color:#5f6368">
                    {{ $log->description }}
                    @if($log->user)
                        <span style="color:#aaa"> — {{ $log->user->name }}</span>
                    @endif
                </div>
            </div>
            @empty
            <div style="text-align:center;color:#aaa;padding:24px">No activity yet.</div>
            @endforelse
        </div>
    </div>

</div>

{{-- Quick links --}}
<div class="card" style="margin-top:4px">
    <div class="card-body" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
        <span style="font-weight:600"><i class="fas fa-bolt" style="color:var(--warning);margin-right:6px"></i>Quick Actions:</span>
        <a href="{{ route('admin.users') }}" class="btn btn-outline-primary btn-sm"><i class="fas fa-user-plus"></i> Add User</a>
        <a href="{{ route('admin.courses.index') }}" class="btn btn-outline-primary btn-sm"><i class="fas fa-book"></i> Manage Courses</a>
        <a href="{{ route('admin.semesters') }}" class="btn btn-outline-primary btn-sm"><i class="fas fa-calendar-alt"></i> Manage Semesters</a>
        <a href="{{ route('admin.pending') }}" class="btn btn-sm" style="background:var(--warning);color:var(--dark)">
Pending ({{ $pendingCount ?? 0 }})
        </a>
    </div>
</div>

@endsection

