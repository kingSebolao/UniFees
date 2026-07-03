@extends('layouts.app')

@section('title', 'Manage Courses')
@section('page-title', 'Course Management')

@section('sidebar')
@include('admin.partials.sidebar')
@endsection

@section('content')
<div class="mb-4">
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-semibold">All Courses</h2>
        <div class="flex gap-2">
            <a href="{{ route('admin.courses.create') }}" class="btn btn-primary">
                <i class="fas fa-plus-circle"></i> Add New Course
            </a>
            <button type="button" class="btn btn-warning" onclick="showBulkUpdateModal()">
                <i class="fas fa-edit"></i> Bulk Update Fees
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.courses.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="form-label">Faculty</label>
                    <select name="faculty_id" class="form-control" onchange="this.form.submit()">
                        <option value="">All Faculties</option>
                        @foreach($faculties as $faculty)
                            <option value="{{ $faculty->id }}" {{ request('faculty_id') == $faculty->id ? 'selected' : '' }}>
                                {{ $faculty->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                
                <div>
                    <label class="form-label">Program</label>
                    <select name="program_id" class="form-control" onchange="this.form.submit()">
                        <option value="">All Programs</option>
                        @foreach($programs as $program)
                            <option value="{{ $program->id }}" {{ request('program_id') == $program->id ? 'selected' : '' }}>
                                {{ $program->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                
                <div>
                    <label class="form-label">Level</label>
                    <select name="level" class="form-control" onchange="this.form.submit()">
                        <option value="">All Levels</option>
                        @foreach($levels as $level)
                            <option value="{{ $level }}" {{ request('level') == $level ? 'selected' : '' }}>
                                Level {{ $level }}
                            </option>
                        @endforeach
                    </select>
                </div>
                
                <div class="flex items-end">
                    <button type="submit" class="btn btn-primary w-full">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Courses Table -->
    <div class="card">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Course Name</th>
                        <th>Faculty</th>
                        <th>Program</th>
                        <th>Level</th>
                        <th>Credits</th>
                        <th>Fee (BWP)</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($courses as $course)
                    <tr>
                        <td>
                            <span class="badge badge-primary">{{ $course->course_code }}</span>
                        </td>
                        <td class="font-semibold">{{ $course->course_name }}</td>
                        <td>{{ $course->faculty->name ?? 'N/A' }}</td>
                        <td>{{ $course->program->code ?? 'N/A' }}</td>
                        <td>
                            <span class="badge badge-info">Level {{ $course->level }}</span>
                        </td>
                        <td>{{ $course->credits }} cr</td>
                        <td class="font-bold text-success">P {{ number_format($course->fee, 2) }}</td>
                        <td>
                            <span class="badge badge-{{ $course->is_active ? 'success' : 'danger' }}">
                                {{ $course->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td>
                            <div class="flex gap-2">
                                <a href="{{ route('admin.courses.edit', $course) }}" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
 class="inline">
                                    @csrf
                                    title="Toggle status"
                                    <button type="submit" 
                                            class="btn btn-sm {{ $course->is_active ? 'btn-danger' : 'btn-success' }}"
                                            onclick="return confirm('{{ $course->is_active ? 'Deactivate' : 'Activate' }} this course?')">
                                        <i class="fas fa-{{ $course->is_active ? 'ban' : 'check' }}"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">
                            No courses found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($courses->hasPages())
        <div class="card-footer">
            {{ $courses->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Bulk Update Modal -->
<div id="bulkUpdateModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="text-lg font-semibold">Bulk Update Course Fees</h3>
            <button type="button" onclick="hideBulkUpdateModal()" class="close">&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.courses.bulk-update-fee') }}">
            @csrf
            <div class="modal-body">
                <div class="form-group mb-4">
                    <label class="form-label">Faculty <span class="text-danger">*</span></label>
                    <select name="faculty_id" id="bulk_faculty_id" class="form-control" required>
                        <option value="">Select Faculty</option>
                        @foreach($faculties as $faculty)
                            <option value="{{ $faculty->id }}">{{ $faculty->name }}</option>
                        @endforeach
                    </select>
                </div>
                
                <div class="form-group mb-4">
                    <label class="form-label">Program (Optional)</label>
                    <select name="program_id" id="bulk_program_id" class="form-control">
                        <option value="">All Programs</option>
                    </select>
                </div>
                
                <div class="form-group mb-4">
                    <label class="form-label">Level (Optional)</label>
                    <select name="level" class="form-control">
                        <option value="">All Levels</option>
                        @foreach($levels as $level)
                            <option value="{{ $level }}">Level {{ $level }}</option>
                        @endforeach
                    </select>
                </div>
                
                <div class="form-group mb-4">
                    <label class="form-label">Action <span class="text-danger">*</span></label>
                    <select name="action" id="bulk_action" class="form-control" required>
                        <option value="set">Set to specific amount</option>
                        <option value="increase_by_percentage">Increase by percentage (%)</option>
                        <option value="increase_by_amount">Increase by amount (P)</option>
                    </select>
                </div>
                
                <div class="form-group mb-4">
                    <label class="form-label">Value <span class="text-danger">*</span></label>
                    <input type="number" name="fee" step="0.01" min="0" class="form-control" required>
                </div>
                
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    This action will affect multiple courses. Please review your selection carefully.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="hideBulkUpdateModal()">Cancel</button>
                <button type="submit" class="btn btn-warning" onclick="return confirm('Are you sure you want to bulk update fees?')">
                    <i class="fas fa-save"></i> Update Fees
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function showBulkUpdateModal() {
    document.getElementById('bulkUpdateModal').style.display = 'flex';
}

function hideBulkUpdateModal() {
    document.getElementById('bulkUpdateModal').style.display = 'none';
}

// Load programs when faculty changes
document.getElementById('bulk_faculty_id').addEventListener('change', function() {
    const facultyId = this.value;
    const programSelect = document.getElementById('bulk_program_id');
    
    programSelect.innerHTML = '<option value="">All Programs</option>';
    
    if (facultyId) {
        fetch(`/admin/faculties/${facultyId}/programs`)
            .then(response => response.json())
            .then(programs => {
                programs.forEach(program => {
                    const option = document.createElement('option');
                    option.value = program.id;
                    option.textContent = program.name;
                    programSelect.appendChild(option);
                });
            });
    }
});
</script>

<style>
.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.modal-content {
    background: white;
    border-radius: 12px;
    max-width: 500px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    padding: 20px;
    border-bottom: 1px solid var(--border);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-body {
    padding: 20px;
}

.modal-footer {
    padding: 20px;
    border-top: 1px solid var(--border);
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

.close {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #999;
}

.close:hover {
    color: #333;
}
</style>
@endsection