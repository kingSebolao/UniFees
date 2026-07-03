@extends('layouts.app')

@section('title', 'Finance Dashboard')
@section('page-title', 'Finance Dashboard')

@section('sidebar')
<div class="nav-section">
    <div class="nav-section-title">Finance</div>
    <a href="{{ route('finance.dashboard') }}" class="nav-link active">
        <i class="fas fa-chart-line"></i><span>Dashboard</span>
    </a>
    <a href="{{ route('finance.students') }}" class="nav-link">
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
        @php 
            $unread = \App\Models\Message::where('receiver_email', Auth::user()->email)->where('is_read', false)->count(); 
        @endphp
        @if($unread > 0)
            <span class="badge">{{ $unread }}</span>
        @endif
    </a>
</div>
@endsection

@section('content')

@if(!$activeSemester && (!$selectedSemester || !$selectedSemester->name))
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        No semester found. Please create and activate a semester in the admin panel.
    </div>
@else
    {{-- Semester Selector --}}
    <div class="card mb-4">
        <div class="card-body">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
                <div>
                    <i class="fas fa-calendar-alt" style="color: var(--primary); margin-right: 10px;"></i>
                    <strong>Showing Analytics for:</strong>
                </div>
                <form method="GET" action="{{ route('finance.dashboard') }}" style="display: inline-block;">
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
                </form>
                @if($selectedSemester && $selectedSemester->is_active)
                    <span class="badge badge-success">Active Semester</span>
                @elseif($selectedSemester)
                    <span class="badge badge-secondary">Archived</span>
                @endif
            </div>
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-users"></i></div>
            <div class="stat-value">{{ number_format($stats['totalStudents'] ?? 0) }}</div>
            <div class="stat-label">Total Students</div>
            <small class="text-muted">{{ $selectedSemester ? $selectedSemester->name : 'N/A' }}</small>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#e6f4ea;color:#137333"><i class="fas fa-money-bill-wave"></i></div>
            <div class="stat-value" style="color:var(--secondary)">P {{ number_format($stats['semesterRevenue'] ?? 0, 2) }}</div>
            <div class="stat-label">Collected This Semester</div>
            <small class="text-muted">of P {{ number_format($stats['semesterTotalFees'] ?? 0, 2) }}</small>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#fce8e6;color:#c5221f"><i class="fas fa-exclamation-circle"></i></div>
            <div class="stat-value" style="color:var(--danger)">P {{ number_format($stats['totalOutstanding'] ?? 0, 2) }}</div>
            <div class="stat-label">Outstanding Balance</div>
            <small class="text-muted">For this semester</small>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:#fef7e0;color:#b45f06"><i class="fas fa-percentage"></i></div>
            <div class="stat-value" style="color:#b45f06">{{ min(100, $stats['collectionRate'] ?? 0) }}%</div>
            <div class="stat-label">Collection Rate</div>
            <small class="text-muted">{{ $stats['fullyPaid'] ?? 0 }}/{{ $stats['totalStudents'] ?? 0 }} students paid</small>
        </div>
    </div>

    {{-- Payment Trends Chart --}}
    @if(isset($stats['paymentTrends']) && count($stats['paymentTrends']) > 0)
    <div class="card mb-4">
        <div class="card-header">
            <h3><i class="fas fa-chart-line"></i> Payment Trends (Last 30 Days)</h3>
            <span class="badge badge-primary">{{ $selectedSemester ? $selectedSemester->name : 'N/A' }}</span>
        </div>
        <div class="card-body">
            <canvas id="paymentTrendsChart" style="width: 100%; height: 300px;"></canvas>
        </div>
    </div>
    @endif

    {{-- Two column layout --}}
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">

        {{-- Left Column: Student Fee Status --}}
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-users" style="margin-right:8px"></i>Fee Status Overview</h3>
                <a href="{{ route('finance.students', ['semester' => $selectedSemester ? $selectedSemester->name : '']) }}" class="btn btn-outline-primary btn-sm">View All</a>
            </div>
            <div class="card-body" style="padding:0">
                <div style="display:grid;grid-template-columns:1fr 1fr;border-bottom:1px solid var(--border)">
                    <div style="padding:20px;border-right:1px solid var(--border);text-align:center">
                        <div style="font-size:1.8rem;font-weight:700;color:var(--secondary)">{{ $stats['fullyPaid'] ?? 0 }}</div>
                        <div style="color:#5f6368;font-size:.85rem">Fully Paid</div>
                        <small class="text-muted">{{ $stats['totalStudents'] > 0 ? round(($stats['fullyPaid'] / $stats['totalStudents']) * 100, 1) : 0 }}% of students</small>
                    </div>
                    <div style="padding:20px;text-align:center">
                        <div style="font-size:1.8rem;font-weight:700;color:var(--danger)">{{ $stats['underpaid'] ?? 0 }}</div>
                        <div style="color:#5f6368;font-size:.85rem">Have Balance</div>
                        <small class="text-muted">Outstanding: P {{ number_format($stats['totalOutstanding'] ?? 0, 2) }}</small>
                    </div>
                </div>

                {{-- Students with highest balances --}}
                @if(isset($stats['studentsWithBalance']) && $stats['studentsWithBalance']->count() > 0)
                <div style="padding:16px 20px;border-bottom:1px solid var(--border);background: #f8f9fa;">
                    <strong style="font-size:.9rem"><i class="fas fa-exclamation-triangle" style="color: var(--warning);"></i> Students with Highest Balances</strong>
                </div>
                @foreach($stats['studentsWithBalance'] as $item)
                <div style="padding:12px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center">
                    <div style="display:flex;align-items:center;gap:10px">
                        <div style="width:34px;height:34px;border-radius:50%;background:var(--primary-light);color:var(--primary);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.75rem;flex-shrink:0">
                            {{ strtoupper(substr($item['student']->name ?? 'U', 0, 2)) }}
                        </div>
                        <div>
                            <div style="font-weight:500;font-size:.88rem">{{ $item['student']->name }}</div>
                            <div style="font-size:.72rem;color:#aaa">{{ $item['student']->student_id ?? 'N/A' }}</div>
                        </div>
                    </div>
                    <div style="text-align:right">
                        <div style="font-weight:700;color:var(--danger)">P {{ number_format($item['balance'], 2) }}</div>
                        <div style="font-size:.7rem;color:#5f6368">Total: P {{ number_format($item['total_fees'], 2) }}</div>
                    </div>
                </div>
                @endforeach
                @endif

                {{-- Recent payments --}}
                <div style="padding:16px 20px;border-bottom:1px solid var(--border);background: #f8f9fa;">
                    <strong style="font-size:.9rem"><i class="fas fa-history"></i> Recent Payments</strong>
                </div>
                @forelse(($stats['recentPayments'] ?? collect()) as $p)
                <div style="padding:12px 20px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center">
                    <div style="display:flex;align-items:center;gap:10px">
                        <div style="width:34px;height:34px;border-radius:50%;background:var(--primary-light);color:var(--primary);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.75rem;flex-shrink:0">
                            {{ strtoupper(substr($p->user->name ?? 'U', 0, 2)) }}
                        </div>
                        <div>
                            <div style="font-weight:500;font-size:.88rem">{{ $p->user->name ?? 'Unknown' }}</div>
                            <div style="font-size:.75rem;color:#aaa">{{ $p->payment_date->format('d M Y') }}</div>
                        </div>
                    </div>
                    <div style="text-align:right">
                        <div style="font-weight:700;color:var(--secondary)">P {{ number_format($p->amount, 2) }}</div>
                        <span class="badge badge-success" style="font-size:.7rem">{{ ucfirst($p->status) }}</span>
                    </div>
                </div>
                @empty
                <div style="text-align:center;color:#aaa;padding:24px">No payments recorded for this semester.</div>
                @endforelse
            </div>
        </div>

        {{-- Right Column: Record Payment and Semester Summary --}}
        <div>
            {{-- Record Payment Form --}}
            <div class="card mb-4">
                <div class="card-header">
                    <h3><i class="fas fa-plus-circle" style="margin-right:8px;color:var(--secondary)"></i>Record Payment</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('finance.payments.store') }}">
                        @csrf
                        <div class="form-group">
                            <label>Student</label>
                            <select name="student_email" class="form-control" required>
                                <option value="">Select student…</option>
                                @foreach(\App\Models\User::where('role','student')->where('status','active')->orderBy('name')->get() as $s)
                                    <option value="{{ $s->email }}" {{ old('student_email') == $s->email ? 'selected' : '' }}>
                                        {{ $s->name }} ({{ $s->student_id ?? 'N/A' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Semester</label>
                            <select name="semester_name" class="form-control" required>
                                @foreach($allSemesters ?? [] as $sem)
                                    <option value="{{ $sem->name }}" {{ ($selectedSemester && $selectedSemester->name == $sem->name) ? 'selected' : '' }}>
                                        {{ $sem->name }}
                                        @if($sem->is_active)
                                            (Active)
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Amount (P)</label>
                            <input type="number" name="amount" step="0.01" min="0.01" class="form-control" placeholder="0.00" value="{{ old('amount') }}" required>
                        </div>
                        <div class="form-group">
                            <label>Payment Date</label>
                            <input type="date" name="payment_date" class="form-control" value="{{ old('payment_date', date('Y-m-d')) }}" required>
                        </div>
                        <div class="form-group">
                            <label>Method</label>
                            <select name="payment_method" class="form-control" required>
                                <option value="cash" {{ old('payment_method') == 'cash' ? 'selected' : '' }}>Cash</option>
                                <option value="bank_transfer" {{ old('payment_method') == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                                <option value="mobile_money" {{ old('payment_method') == 'mobile_money' ? 'selected' : '' }}>Mobile Money</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Reference</label>
                            <input type="text" name="payment_reference" id="paymentReference" class="form-control" value="{{ old('payment_reference') }}" required placeholder="Enter reference or leave for auto-generation">
                        </div>
                        <button type="submit" class="btn btn-success" style="width:100%">
                            <i class="fas fa-save"></i> Record Payment
                        </button>
                    </form>
                </div>
            </div>

            {{-- Semester Summary Card --}}
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-chart-bar"></i> Semester Collection Summary</h3>
                </div>
                <div class="card-body" style="padding:0">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Semester</th>
                                    <th>Total Fees</th>
                                    <th>Collected</th>
                                    <th>Rate</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($semesterSummaries ?? [] as $summary)
                                <tr>
                                    <td>
                                        {{ $summary['semester']->name }}
                                        @if($summary['semester']->is_active)
                                            <span class="badge badge-success" style="font-size: 0.7rem;">Active</span>
                                        @endif
                                    </td>
                                    <td>P {{ number_format($summary['total_fees'], 2) }}</td>
                                    <td>P {{ number_format($summary['total_paid'], 2) }}</td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <div class="progress" style="flex: 1; height: 6px;">
                                                <div class="progress-bar" style="width: {{ min(100, $summary['collection_rate']) }}%;"></div>
                                            </div>
                                            <span>{{ min(100, $summary['collection_rate']) }}%</span>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" style="text-align:center;color:#aaa;padding:24px">No semesters found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Payment Trends Chart
    @if(isset($stats['paymentTrends']) && count($stats['paymentTrends']) > 0)
    const ctx = document.getElementById('paymentTrendsChart');
    if (ctx) {
        const trends = @json($stats['paymentTrends']);
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: trends.map(t => t.date),
                datasets: [{
                    label: 'Daily Collections (P)',
                    data: trends.map(t => t.amount),
                    borderColor: '#1a73e8',
                    backgroundColor: 'rgba(26, 115, 232, 0.1)',
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'P ' + context.raw.toLocaleString('en-BW', {minimumFractionDigits: 2});
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        ticks: {
                            callback: function(value) {
                                return 'P ' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }
    @endif

    // Auto-fill payment reference when student is selected
    $('select[name="student_email"]').change(function() {
        var studentEmail = $(this).val();
        var semesterName = $('select[name="semester_name"]').val();
        if (studentEmail && semesterName) {
            $.get('/finance/payment-plan-ref/' + encodeURIComponent(studentEmail), function(data) {
                if (data.reference) {
                    $('#paymentReference').val(data.reference);
                } else {
                    $('#paymentReference').val('');
                }
            }).fail(function() {
                $('#paymentReference').val('');
            });
        } else {
            $('#paymentReference').val('');
        }
    });
});
</script>
@endpush