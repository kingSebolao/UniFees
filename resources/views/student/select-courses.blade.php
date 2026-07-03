@extends('layouts.app')

@section('title', 'Select Courses')
@section('page-title', 'Select Your Courses')

@section('sidebar')
<div class="nav-section">
    <div class="nav-section-title">My Account</div>
    <a href="{{ route('student.dashboard') }}" class="nav-link">
        <i class="fas fa-chart-pie"></i><span>Dashboard</span>
    </a>
    <a href="{{ route('student.payment-plan.index') }}" class="nav-link">
        <i class="fas fa-calendar-check"></i><span>Payment Plan</span>
    </a>
</div>
<div class="nav-section">
    <div class="nav-section-title">Communication</div>
    <a href="{{ route('student.messages') }}" class="nav-link">
        <i class="fas fa-comments"></i><span>Messages</span>
    </a>
</div>
@endsection

@section('content')
<style>
    .semester-info {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        padding: 25px;
        border-radius: 12px;
        margin-bottom: 30px;
        text-align: center;
        color: white;
    }
    .semester-name {
        font-weight: 600;
        font-size: 1.3rem;
        margin-bottom: 8px;
    }
    .filters-section {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 30px;
        padding: 25px;
        background: white;
        border-radius: 12px;
        border: 1px solid var(--border);
    }
    .form-label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: var(--dark);
        font-size: 0.9rem;
    }
    .form-control {
        width: 100%;
        padding: 12px 15px;
        border: 2px solid var(--border);
        border-radius: 8px;
        font-size: 0.95rem;
        transition: all 0.3s ease;
    }
    .form-control:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.1);
    }
    .checkbox-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }
    .course-checkbox {
        border: 2px solid var(--border);
        border-radius: 12px;
        padding: 20px;
        transition: all 0.3s ease;
        cursor: pointer;
        background: white;
        display: block;
        position: relative;
    }
    .course-checkbox:hover {
        border-color: var(--primary);
        box-shadow: 0 5px 15px rgba(26, 115, 232, 0.15);
        transform: translateY(-2px);
    }
    .course-checkbox.checked {
        border-color: var(--primary);
        background: var(--primary-light);
        box-shadow: 0 5px 15px rgba(26, 115, 232, 0.2);
    }
    .course-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 12px;
    }
    .course-code {
        font-weight: 700;
        font-size: 1rem;
        color: var(--primary);
        background: var(--primary-light);
        padding: 4px 10px;
        border-radius: 20px;
    }
    .fee {
        font-weight: 600;
        color: var(--secondary);
        font-size: 1rem;
    }
    .course-description {
        color: #5f6368;
        line-height: 1.5;
        font-size: 0.9rem;
        margin-top: 8px;
    }
    .checkbox {
        display: none;
    }
    .btn-section {
        text-align: center;
        margin-top: 40px;
        display: flex;
        gap: 15px;
        justify-content: center;
    }
    .selection-summary {
        margin-top: 30px;
        padding: 20px;
        background: white;
        border-radius: 12px;
        border: 1px solid var(--border);
    }
    .selection-summary h4 {
        color: var(--primary);
        margin-bottom: 15px;
    }
    .selected-courses {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 15px;
    }
    .selected-courses div {
        background: var(--primary-light);
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        color: var(--primary-dark);
    }
    .text-danger {
        color: var(--danger);
    }
    .text-muted {
        color: #6c757d;
    }
    .small {
        font-size: 0.85rem;
    }
    @media (max-width: 768px) {
        .checkbox-grid {
            grid-template-columns: 1fr;
        }
        .filters-section {
            grid-template-columns: 1fr;
        }
        .btn-section {
            flex-direction: column;
        }
    }
</style>

<div class="semester-info">
    <div class="semester-name">
        <i class="fas fa-calendar-alt"></i> {{ $semester->name ?? 'Active Semester' }}
    </div>
    <p class="mt-2">Select <strong>1-6</strong> courses you are registered for this semester</p>
    <small><i class="fas fa-info-circle"></i> Courses shown are based on your program and open for registration</small>
</div>

<div class="filters-section">
    <div>
        <label class="form-label">Faculty <span class="text-danger">*</span></label>
        <select id="facultySelect" class="form-control" onchange="loadPrograms()">
            <option value="">-- Select Faculty --</option>
            @foreach($faculties ?? [] as $faculty)
                <option value="{{ $faculty->code }}">{{ $faculty->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label">Program <span class="text-danger">*</span></label>
        <select id="programSelect" class="form-control" disabled onchange="loadCourses()">
            <option value="">-- First select faculty --</option>
        </select>
    </div>
</div>

<form method="POST" action="{{ route('student.courses.store') }}" id="courseForm">
    @csrf
    <input type="hidden" name="program_code" id="selectedProgramCode" value="">

    <div id="courseGrid" class="checkbox-grid">
        <div style="grid-column: 1 / -1; text-align: center; color: #aaa; padding: 60px;">
            <i class="fas fa-search fa-3x mb-3" style="opacity: 0.3;"></i>
            <p>Select a faculty and program to view available courses</p>
        </div>
    </div>

    <div class="btn-section">
        <a href="{{ route('student.payment-plan.index') }}" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <button type="submit" class="btn btn-primary" id="submitBtn" disabled>
            <i class="fas fa-arrow-right"></i> Next: Create Payment Plan
        </button>
    </div>
</form>

<div class="selection-summary" id="selectionSummary" style="display: none;">
    <h4><i class="fas fa-check-circle"></i> Selected Courses (<span id="selectedCount">0</span>/6)</h4>
    <div class="selected-courses" id="selectedList"></div>
    <div><strong>Total Fees:</strong> <span id="totalFees" style="color: var(--secondary); font-size: 1.1rem;">P0.00</span></div>
    <p class="small text-muted mt-2"><i class="fas fa-info-circle"></i> Maximum 6 courses allowed per semester</p>
</div>

<script>
    const enrolledCourseIds = {!! json_encode($enrolledCourseIds ?? []) !!};

    function loadPrograms() {
        const facultyCode = document.getElementById('facultySelect').value;
        const programSelect = document.getElementById('programSelect');
        const courseGrid = document.getElementById('courseGrid');
        
        document.getElementById('selectedProgramCode').value = '';

        if (!facultyCode) {
            programSelect.innerHTML = '<option value="">-- First select faculty --</option>';
            programSelect.disabled = true;
            courseGrid.innerHTML = `
                <div style="grid-column: 1 / -1; text-align: center; color: #aaa; padding: 60px;">
                    <i class="fas fa-search fa-3x mb-3" style="opacity: 0.3;"></i>
                    <p>Select a faculty first</p>
                </div>
            `;
            updateSelection();
            return;
        }

        programSelect.disabled = true;
        programSelect.innerHTML = '<option>Loading programs...</option>';

        fetch(`/student/faculties/${facultyCode}/programs`)
            .then(response => response.json())
            .then(programs => {
                programSelect.innerHTML = '<option value="">-- Select Program --</option>';
                if (programs.length === 0) {
                    programSelect.innerHTML = '<option value="">No programs found</option>';
                } else {
                    programs.forEach(program => {
                        const option = new Option(program.name, program.code);
                        programSelect.appendChild(option);
                    });
                }
                programSelect.disabled = false;
            })
            .catch(error => {
                console.error('Error loading programs:', error);
                programSelect.innerHTML = '<option value="">Error loading programs</option>';
                programSelect.disabled = false;
            });
    }

    document.getElementById('programSelect').addEventListener('change', function() {
        document.getElementById('selectedProgramCode').value = this.value;
        loadCourses();
    });

    function loadCourses() {
        const programCode = document.getElementById('programSelect').value;
        const courseGrid = document.getElementById('courseGrid');

        if (!programCode) {
            courseGrid.innerHTML = `
                <div style="grid-column: 1 / -1; text-align: center; color: #aaa; padding: 60px;">
                    <i class="fas fa-search fa-3x mb-3" style="opacity: 0.3;"></i>
                    <p>Select a program to load courses</p>
                </div>
            `;
            updateSelection();
            return;
        }

        courseGrid.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 40px;"><i class="fas fa-spinner fa-spin fa-2x" style="color: var(--primary);"></i><p class="mt-2">Loading courses...</p></div>';

        fetch(`/student/programs/${programCode}/courses`)
            .then(response => response.json())
            .then(courses => {
                courseGrid.innerHTML = '';
                if (courses.length === 0) {
                    courseGrid.innerHTML = `
                        <div style="grid-column: 1 / -1; text-align: center; color: #aaa; padding: 60px;">
                            <i class="fas fa-inbox fa-3x mb-3" style="opacity: 0.3;"></i>
                            <p>No courses available for this program this semester.</p>
                            <p class="small text-muted">Make sure courses are linked to the active semester in the admin panel.</p>
                        </div>
                    `;
                } else {
                    courses.forEach(course => {
                        const label = createCourseCheckbox(course);
                        courseGrid.appendChild(label);
                    });
                }
                rebindCheckboxes();
            })
            .catch(error => {
                console.error('Error loading courses:', error);
                courseGrid.innerHTML = `
                    <div style="grid-column: 1 / -1; text-align: center; color: var(--danger); padding: 60px;">
                        <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                        <p>Error loading courses. Please try again.</p>
                        <p class="small">${error.message}</p>
                    </div>
                `;
            });
    }

    function createCourseCheckbox(course) {
        const label = document.createElement('label');
        const isChecked = enrolledCourseIds.includes(course.course_code);
        label.className = `course-checkbox ${isChecked ? 'checked' : ''}`;
        label.innerHTML = `
            <input type="checkbox" name="courses[]" value="${course.course_code}" class="checkbox" ${isChecked ? 'checked' : ''}>
            <div class="course-header">
                <span class="course-code">${escapeHtml(course.course_code)}</span>
                <span class="fee">P${Number(course.fee).toLocaleString('en-BW', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>
            </div>
            <div class="course-description">${escapeHtml(course.course_name)}</div>
        `;
        return label;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function rebindCheckboxes() {
        const checkboxes = document.querySelectorAll('input[name="courses[]"]');
        checkboxes.forEach(checkbox => {
            checkbox.removeEventListener('change', updateSelection);
            checkbox.addEventListener('change', updateSelection);
        });
        updateSelection();
    }

    function updateSelection() {
        const submitBtn = document.getElementById('submitBtn');
        const selectionSummary = document.getElementById('selectionSummary');
        const selectedCountEl = document.getElementById('selectedCount');
        const selectedList = document.getElementById('selectedList');
        const totalFeesEl = document.getElementById('totalFees');

        let count = 0;
        let total = 0;
        selectedList.innerHTML = '';

        const checkboxes = document.querySelectorAll('input[name="courses[]"]');
        checkboxes.forEach(checkbox => {
            const label = checkbox.closest('.course-checkbox');
            if (label) {
                const feeText = label.querySelector('.fee')?.textContent.replace('P', '').replace(/,/g, '') || '0';
                const fee = parseFloat(feeText) || 0;

                if (checkbox.checked) {
                    count++;
                    total += fee;
                    const courseCode = label.querySelector('.course-code')?.textContent || 'Unknown';
                    const div = document.createElement('div');
                    div.innerHTML = `<i class="fas fa-book"></i> ${escapeHtml(courseCode)}`;
                    selectedList.appendChild(div);
                }

                label.classList.toggle('checked', checkbox.checked);
            }
        });

        selectedCountEl.textContent = count;
        totalFeesEl.textContent = 'P' + total.toLocaleString('en-BW', { minimumFractionDigits: 2 });
        selectionSummary.style.display = count > 0 ? 'block' : 'none';

        if (submitBtn) {
            submitBtn.disabled = count === 0 || count > 6;
            if (count > 6) {
                submitBtn.title = 'Maximum 6 courses allowed';
            } else if (count === 0) {
                submitBtn.title = 'Please select at least 1 course';
            } else {
                submitBtn.title = '';
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const courseGrid = document.getElementById('courseGrid');
        if (courseGrid && courseGrid.children.length === 0) {
            courseGrid.innerHTML = `
                <div style="grid-column: 1 / -1; text-align: center; color: #aaa; padding: 60px;">
                    <i class="fas fa-search fa-3x mb-3" style="opacity: 0.3;"></i>
                    <p>Select a faculty and program to view available courses</p>
                </div>
            `;
        }
    });
</script>
@endsection