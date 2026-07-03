@extends('layouts.app')

@section('title', 'Semesters')
@section('page-title', 'Semester Management')

@section('sidebar')
    @include('admin.sidebar')
@endsection

@section('content')
<div style="display:grid;grid-template-columns:360px 1fr;gap:20px;align-items:start">

    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-calendar-plus" style="margin-right:8px;color:var(--warning)"></i>Create Semester</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.semesters.store') }}">
                @csrf
                <div class="form-group">
                    <label>Semester Name</label>
                    <input type="text" name="name" class="form-control"
                           placeholder="e.g. Semester 1 2025" value="{{ old('name') }}" required>
                </div>
                <div class="form-group">
                    <label>Academic Year</label>
                    <input type="text" name="academic_year" class="form-control"
                           placeholder="e.g. 2024/2025" value="{{ old('academic_year') }}" required>
                </div>
                <div class="form-group">
                    <label>Semester</label>
                    <select name="semester" class="form-control" required>
                        <option value="">Select Semester</option>
                        <option value="1" {{ old('semester') == '1' ? 'selected' : '' }}>Semester 1</option>
                        <option value="2" {{ old('semester') == '2' ? 'selected' : '' }}>Semester 2</option>
                        <option value="3" {{ old('semester') == '3' ? 'selected' : '' }}>Semester 3</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date" class="form-control"
                           value="{{ old('start_date') }}" required>
                </div>
                <div class="form-group">
                    <label>End Date</label>
                    <input type="date" name="end_date" class="form-control"
                           value="{{ old('end_date') }}" required>
                </div>
                <div class="form-group">
                    <label>Payment Deadline</label>
                    <input type="date" name="payment_deadline" class="form-control"
                           value="{{ old('payment_deadline') }}" required>
                </div>
                <div class="form-group" style="display:flex;align-items:center;gap:10px;margin-bottom:20px">
                    <input type="checkbox" name="is_active" value="1" id="isActive"
                           {{ old('is_active') ? 'checked' : '' }}
                           style="width:16px;height:16px;accent-color:var(--primary)">
                    <label for="isActive" style="margin:0;font-weight:500;font-size:.9rem">
                        Set as active semester
                        <span style="color:#aaa;font-weight:400">(deactivates current)</span>
                    </label>
                </div>
                <button type="submit" class="btn btn-warning" style="width:100%">
                    <i class="fas fa-plus-circle"></i> Create Semester
                </button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-calendar" style="margin-right:8px;color:var(--warning)"></i>All Semesters</h3>
            <span class="badge badge-warning">{{ $semesters->count() }}</span>
        </div>
        <div class="card-body" style="padding:0">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Start</th>
                            <th>End</th>
                            <th>Payment Deadline</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($semesters as $s)
                        <tr>
                            <td style="font-weight:600;font-size:.88rem">{{ $s->name }}</td>
                            <td style="color:#5f6368;font-size:.85rem">{{ $s->start_date->format('d M Y') }}</td>
                            <td style="color:#5f6368;font-size:.85rem">{{ $s->end_date->format('d M Y') }}</td>
                            <td style="color:#5f6368;font-size:.85rem">{{ $s->payment_deadline->format('d M Y') }}</td>
                            <td>
                                <span class="badge badge-{{ $s->is_active ? 'success' : 'danger' }}">
                                    {{ $s->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.semesters.toggle', $s) }}" onsubmit="return confirm('{{ $s->is_active ? 'Deactivate' : 'Activate' }} {{ $s->name }}? This will change the active semester.')">
                                    @csrf
                                    <button type="submit"
                                            class="btn btn-sm {{ $s->is_active ? 'btn-danger' : 'btn-success' }}">
                                        <i class="fas fa-{{ $s->is_active ? 'times' : 'check' }}"></i>
                                        {{ $s->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" style="text-align:center;color:#aaa;padding:32px">No semesters yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection