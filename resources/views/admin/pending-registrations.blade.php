@extends('layouts.app')

@section('title', 'Pending Registrations')
@section('page-title', 'Pending Student Registrations')

@section('sidebar')
    @include('admin.sidebar')
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-user-clock" style="margin-right:8px"></i>Awaiting Approval</h3>
{{ $pendingUsers->count() }} pending
    </div>
    <div class="card-body" style="padding:0">
@if($pendingUsers->isEmpty())
            <div class="alert alert-info" style="margin:20px">
                <i class="fas fa-info-circle"></i> No pending registrations at this time.
            </div>
        @else
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Student ID</th>
                        <th>Phone</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pendingUsers as $u)
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px">
                                <div style="width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#667eea,#764ba2);color:white;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.75rem">
                                    {{ strtoupper(substr($u->name, 0, 2)) }}
                                </div>
                                {{ $u->name }}
                            </div>
                        </td>
                        <td style="color:#5f6368;font-size:.88rem">{{ $u->email }}</td>
                        <td><code>{{ $u->student_id }}</code></td>
                        <td style="color:#5f6368;font-size:.88rem">{{ $u->phone ?? '—' }}</td>
                        <td style="color:#aaa;font-size:.85rem">{{ $u->created_at->format('d M Y H:i') }}</td>
                        <td>
                            <div style="display:flex;gap:6px">
                                <form method="POST" action="{{ route('admin.users.approve', $u) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm"
                                            onclick="return confirm('Approve {{ $u->name }}?')">
                                        <i class="fas fa-check"></i> Approve
                                    </button>
                                </form>
                                <button type="button" class="btn btn-danger btn-sm"
                                        onclick="showRejectModal({{ $u->id }})">
                                    <i class="fas fa-times"></i> Reject
                                </button>
                            </div>
                            <form id="reject-form-{{ $u->id }}" method="POST"
                                  action="{{ route('admin.users.reject', $u) }}" style="display:none">
                                @csrf
                                <input type="hidden" name="reason" id="reject-reason-{{ $u->id }}">
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @endif
    </div>
</div>

{{-- Reject modal --}}
<div id="rejectModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);align-items:center;justify-content:center;z-index:9999">
    <div style="background:white;border-radius:16px;padding:32px;max-width:480px;width:90%">
        <h3 style="margin-bottom:16px">Reject Registration</h3>
        <p style="color:#5f6368;margin-bottom:16px">Please provide a reason for rejection:</p>
        <textarea id="rejectReason" class="form-control" rows="4"
                  placeholder="Reason for rejection..." style="margin-bottom:16px"></textarea>
        <div style="display:flex;gap:10px;justify-content:flex-end">
            <button class="btn" style="background:#f1f3f4;color:var(--dark)" onclick="hideRejectModal()">Cancel</button>
            <button class="btn btn-danger" onclick="submitReject()">Reject Registration</button>
        </div>
    </div>
</div>

<script>
    let currentUserId = null;
    function showRejectModal(id) {
        currentUserId = id;
        document.getElementById('rejectModal').style.display = 'flex';
    }
    function hideRejectModal() {
        document.getElementById('rejectModal').style.display = 'none';
        document.getElementById('rejectReason').value = '';
        currentUserId = null;
    }
    function submitReject() {
        const reason = document.getElementById('rejectReason').value.trim();
        if (!reason) { alert('Please provide a reason.'); return; }
        document.getElementById('reject-reason-' + currentUserId).value = reason;
        document.getElementById('reject-form-' + currentUserId).submit();
    }
</script>
@endsection