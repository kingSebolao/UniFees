@extends('layouts.app')

@section('title', 'Manage Users')
@section('page-title', 'Manage Users')

@section('sidebar')
    @include('admin.sidebar')
@endsection

@section('content')
<div style="display:grid;grid-template-columns:360px 1fr;gap:20px;align-items:start">

    {{-- Create user form --}}
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-user-plus" style="margin-right:8px;color:var(--primary)"></i>Create New User</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" class="form-control"
                           placeholder="e.g. John Doe" value="{{ old('name') }}" required>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" class="form-control"
                           placeholder="user@ub.ac.bw" value="{{ old('email') }}" required>
                </div>
                <div class="form-group" id="student_id_group" style="display: none;">
                    <label>Student ID</label>
                    <input type="text" name="student_id" class="form-control"
                           placeholder="e.g. 202001652" value="{{ old('student_id') }}">
                </div>
                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const roleSelect = document.querySelector('select[name="role"]');
                    const group = document.getElementById('student_id_group');
                    if (!roleSelect || !group) return;
                    
                    function toggleField() {
                        group.style.display = roleSelect.value === 'student' ? 'block' : 'none';
                    }
                    
                    roleSelect.addEventListener('change', toggleField);
                    toggleField();
                });
                </script>
                <div class="form-group">
                    <label>Phone <span style="color:#aaa;font-weight:400">(optional)</span></label>
                    <input type="text" name="phone" class="form-control"
                           placeholder="+267 7X XXX XXX" value="{{ old('phone') }}">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" class="form-control" required>
                        <option value="">Select role…</option>
                        <option value="student"  {{ old('role') === 'student'  ? 'selected' : '' }}>Student</option>
                        <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                        <option value="finance"  {{ old('role') === 'finance'  ? 'selected' : '' }}>Finance Staff</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control"
                           placeholder="Min 8 characters" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="password_confirmation" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%">
                    <i class="fas fa-plus-circle"></i> Create User
                </button>
            </form>
        </div>
    </div>

    {{-- Users table --}}
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-users" style="margin-right:8px"></i>All Users</h3>
            <span class="badge badge-primary">{{ $users->total() }}</span>
        </div>
        <div class="card-body" style="padding:0">
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $u)
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:10px">
                                    <div style="width:34px;height:34px;border-radius:50%;background:var(--primary-dark);color:white;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.75rem;flex-shrink:0">
                                        {{ strtoupper(substr($u->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <div style="font-weight:500;font-size:.88rem">{{ $u->name }}</div>
                                        @if($u->student_id)
                                        <div style="font-size:.72rem;color:#aaa">{{ $u->student_id }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td style="color:#5f6368;font-size:.85rem">{{ $u->email }}</td>
                            <td>
                                <span class="badge badge-{{ $u->role === 'finance' ? 'warning' : 'primary' }}">
                                    {{ ucfirst($u->role) }}
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-{{ $u->status === 'active' ? 'success' : ($u->status === 'pending' ? 'warning' : 'danger') }}">
                                    {{ ucfirst($u->status) }}
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.users.toggle', $u) }}">
                                    @csrf
                                    <button type="submit"
                                            class="btn btn-sm {{ $u->status === 'active' ? 'btn-danger' : 'btn-success' }}"
                                            onclick="return confirm('{{ $u->status === 'active' ? 'Deactivate ' : 'Activate ' }} {{ $u->name }}? This will toggle account status.')">
                                        <i class="fas fa-{{ $u->status === 'active' ? 'user-slash' : 'user-check' }}"></i>
                                        {{ $u->status === 'active' ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" style="text-align:center;color:#aaa;padding:32px">No users found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($users->hasPages())
            <div style="padding:16px 20px;border-top:1px solid var(--border)">
                {{ $users->links() }}
            </div>
            @endif
        </div>
    </div>

</div>
@endsection
