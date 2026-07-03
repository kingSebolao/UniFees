@extends('layouts.app')

@section('title', 'Activity Logs')
@section('page-title', 'Activity Logs')

@section('sidebar')
    @include('admin.sidebar')
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-list-alt" style="margin-right:8px"></i>System Activity</h3>
        <span class="badge badge-primary">{{ $logs->total() }} entries</span>
    </div>
    <div class="card-body" style="padding:0">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr><th>Time</th><th>User</th><th>Action</th><th>Module</th><th>Description</th><th>IP</th></tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    <tr>
                        <td style="font-size:.82rem;color:#5f6368;white-space:nowrap">
                            {{ $log->created_at->format('d M Y H:i') }}
                        </td>
                        <td style="font-size:.85rem">{{ $log->user->name ?? '—' }}</td>
                        <td><span class="badge badge-primary" style="font-size:.72rem">{{ $log->action }}</span></td>
                        <td style="font-size:.82rem;color:#5f6368">{{ $log->module }}</td>
                        <td style="font-size:.82rem;color:#5f6368">{{ $log->description }}</td>
                        <td style="font-size:.78rem;color:#aaa;font-family:monospace">{{ $log->ip_address }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="6" style="text-align:center;color:#aaa;padding:32px">No activity logged yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
        <div style="padding:16px 20px;border-top:1px solid var(--border)">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
@endsection