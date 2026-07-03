@extends('layouts.app')
@section('title', 'Course Fees')
@section('page-title', 'Manage Course Fees')

@section('sidebar')
<div class="nav-section">
    <div class="nav-section-title">Main</div>
    <a href="{{ route('finance.dashboard') }}" class="nav-link">
        <i class="fas fa-chart-pie"></i><span>Dashboard</span>
    </a>
    <a href="{{ route('finance.students') }}" class="nav-link">
        <i class="fas fa-user-graduate"></i><span>Student Fees</span>
    </a>
</div>
<div class="nav-section">
    <div class="nav-section-title">Management</div>
    <a href="{{ route('finance.courseFees') }}" class="nav-link active">
        <i class="fas fa-coins"></i><span>Course Fees</span>
    </a>
</div>
<div class="nav-section">
    <div class="nav-section-title">Communication</div>
    <a href="{{ route('finance.messages') }}" class="nav-link">
        <i class="fas fa-comments"></i><span>Student Queries</span>
    </a>
</div>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-coins me-2 text-warning"></i>Course Fee Schedule</h3>
        <span class="badge badge-primary">{{ $courses->count() }} courses</span>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Course Name</th>
                    <th>Faculty</th>
                    <th>Program</th>
                    <th>Credits</th>
                    <th>Current Fee (BWP)</th>
                    <th>Update Fee</th>
                </tr>
            </thead>
            <tbody>
                @forelse($courses as $course)
                <tr>
                    <td><span class="badge badge-primary" style="font-family:monospace">{{ $course->course_code }}</span></td>
                    <td class="fw-semibold">{{ $course->course_name }}</td>
                    <td class="text-muted small">{{ $course->faculty->name ?? '—' }}</td>
                    <td class="text-muted small">{{ $course->program->name ?? '—' }}</td>
                    <td><span class="badge badge-warning">{{ $course->credits }} cr</span></td>
                    <td class="fw-bold text-success">P {{ number_format($course->fee, 2) }}</td>
                    <td>
                        <form method="POST"
                              action="{{ route('finance.courses.fee.update', $course) }}"
                              style="display:flex;gap:8px;align-items:center">
                            @csrf
                            @method('PATCH')
                            <input type="number"
                                   name="fee"
                                   step="0.01"
                                   min="0"
                                   value="{{ $course->fee }}"
                                   class="form-control"
                                   style="width:130px"
                                   required>
                            <button type="submit" class="btn btn-warning btn-sm">
                                <i class="fas fa-save"></i> Save
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">No active courses found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection