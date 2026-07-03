@extends('layouts.app')

@section('title', 'Courses')
@section('page-title', 'Course Management')

@section('sidebar')
    @include('admin.sidebar')
@endsection

@section('content')
<div style="display:grid;grid-template-columns:360px 1fr;gap:20px;align-items:start">

    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-plus-circle" style="margin-right:8px;color:var(--secondary)"></i>Add New Course</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.courses.store') }}">
                @csrf
                <div class="form-group">
                    <label>Faculty</label>
                    <select name="faculty_code" id="facultySelect" class="form-control" required onchange="loadPrograms()">
                        <option value="">Select Faculty...</option>
                        @foreach($faculties as $f)
                            <option value="{{ $f->code }}" {{ old('faculty_code') == $f->code ? 'selected' : '' }}>{{ $f->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Program (Optional)</label>
                    <select name="program_code" id="programSelect" class="form-control">
                        <option value="">Select Program...</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Course Code</label>
                    <input type="text" name="course_code" class="form-control"
                           placeholder="e.g. CS101" value="{{ old('course_code') }}" required>
                </div>
                <div class="form-group">
                    <label>Course Name</label>
                    <input type="text" name="course_name" class="form-control"
                           placeholder="e.g. Introduction to Programming"
                           value="{{ old('course_name') }}" required>
                </div>
                <div class="form-group">
                    <label>Credits</label>
                    <input type="number" name="credits" min="1" max="6" class="form-control"
                           placeholder="3" value="{{ old('credits', 3) }}" required>
                </div>
                <div class="form-group">
                    <label>Fee (BWP)</label>
                    <input type="number" name="fee" step="0.01" min="0" class="form-control"
                           placeholder="3500.00" value="{{ old('fee') }}" required>
                </div>

                <div class="form-group">
                    <label>Level</label>
                    <select name="level" class="form-control">
                        <option value="">No specific level (Interdisciplinary)</option>
                        <option value="100" {{ old('level') == '100' ? 'selected' : '' }}>100 (Year 1)</option>
                        <option value="200" {{ old('level') == '200' ? 'selected' : '' }}>200 (Year 2)</option>
                        <option value="300" {{ old('level') == '300' ? 'selected' : '' }}>300 (Year 3)</option>
                        <option value="400" {{ old('level') == '400' ? 'selected' : '' }}>400 (Year 4)</option>
                        <option value="500" {{ old('level') == '500' ? 'selected' : '' }}>500 (Year 5)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Course description (optional)">{{ old('description') }}</textarea>
                </div>

                <button type="submit" class="btn btn-success" style="width:100%">
                    <i class="fas fa-plus-circle"></i> Add Course
                </button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-book" style="margin-right:8px;color:var(--secondary)"></i>All Courses</h3>
            <span class="badge badge-success">{{ $courses->total() }}</span>
        </div>
        <div class="card-body" style="padding:0">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr><th>Code</th><th>Course Name</th><th>Fee</th><th>Credits</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        @forelse($courses as $c)
                        <tr>
                            <td><span class="badge badge-primary" style="font-family:monospace">{{ $c->course_code }}</span></td>
                            <td style="font-weight:500;font-size:.88rem">{{ $c->course_name }}</td>
                            <td style="font-weight:700;color:var(--secondary)">P {{ number_format($c->fee, 2) }}</td>
                            <td><span class="badge" style="background:#f1f3f4;color:#5f6368">{{ $c->credits }} cr</span></td>
                            <td>
                                <span class="badge badge-{{ $c->is_active ? 'success' : 'danger' }}">
                                    {{ $c->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td style="white-space: nowrap;">
                                <form method="POST" action="{{ route('admin.courses.toggle', $c) }}" style="display:inline">
                                    @csrf
                                    <button type="submit" 
                                            class="btn btn-sm {{ $c->is_active ? 'btn-danger' : 'btn-success' }}"
                                            onclick="return confirm('{{ $c->is_active ? 'Deactivate' : 'Activate' }} {{ $c->course_code }}?')"
                                            title="Toggle status">
                                        <i class="fas fa-{{ $c->is_active ? 'times' : 'check' }}"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" style="text-align:center;color:#aaa;padding:32px">No courses yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($courses->hasPages())
            <div style="padding:16px 20px;border-top:1px solid var(--border)">{{ $courses->links() }}</div>
            @endif
        </div>
    </div>

</div>

<script>
function loadPrograms() {
    const facultyCode = document.getElementById('facultySelect').value;
    const programSelect = document.getElementById('programSelect');
    if (!facultyCode) {
        programSelect.innerHTML = '<option value="">Select Program...</option>';
        programSelect.disabled = true;
        return;
    }
    programSelect.disabled = true;
    programSelect.innerHTML = '<option>Loading programs...</option>';
    fetch(`/admin/faculties/${facultyCode}/programs`)
        .then(response => response.json())
        .then(programs => {
            programSelect.innerHTML = '<option value="">Select Program...</option>';
            programs.forEach(p => {
                const option = new Option(p.name, p.code);
                programSelect.appendChild(option);
            });
            programSelect.disabled = false;
        })
        .catch(error => {
            console.error('Error loading programs:', error);
            programSelect.innerHTML = '<option value="">Error loading programs</option>';
            programSelect.disabled = false;
        });
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById('facultySelect').value) {
        loadPrograms();
    }
});
</script>
@endsection