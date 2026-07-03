@extends('layouts.app')

@section('title', 'Messages')
@section('page-title', 'Messages & Queries')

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
    <a href="{{ route('student.messages') }}" class="nav-link active">
        <i class="fas fa-comments"></i><span>Messages</span>
        @if($received->where('is_read', false)->count() > 0)
            <span class="badge">{{ $received->where('is_read', false)->count() }}</span>
        @endif
    </a>
</div>
@endsection

@section('content')

@if(session('success'))
<div class="alert alert-success">
    <i class="fas fa-check-circle"></i> {{ session('success') }}
</div>
@endif

@if(session('error'))
<div class="alert alert-danger">
    <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
</div>
@endif

<div style="display:grid;grid-template-columns:1fr 2fr;gap:20px">

    {{-- Send message form --}}
    <div>
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-paper-plane" style="margin-right:8px;color:var(--primary)"></i>Send Query to Finance</h3>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('student.messages.send') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group">
                        <label>Subject <span class="text-danger">*</span></label>
                        <input type="text" name="subject" class="form-control"
                               placeholder="e.g., Query about my fee balance" required>
                    </div>
                    <div class="form-group">
                        <label>Message <span class="text-danger">*</span></label>
                        <textarea name="body" class="form-control" rows="6"
                                  placeholder="Describe your query in detail..." required></textarea>
                    </div>
                    <div class="form-group">
                        <label>Attachment (optional, max 10MB)</label>
                        <input type="file" name="attachment" class="form-control">
                        <small class="text-muted">You can attach a file (PDF, image, etc.)</small>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%">
                        <i class="fas fa-paper-plane"></i> Send to Finance
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Received messages (replies from finance) --}}
    <div>
        <div class="card" style="margin-bottom:20px">
            <div class="card-header">
                <h3><i class="fas fa-inbox" style="margin-right:8px;color:var(--secondary)"></i>Messages from Finance</h3>
                <span class="badge badge-success">{{ $received->count() }}</span>
            </div>
            <div class="card-body" style="padding:0">
                @forelse($received as $msg)
                <div style="padding:16px 20px;border-bottom:1px solid var(--border); {{ !$msg->is_read ? 'background: #e8f0fe;' : '' }}">
                    <div style="display:flex;gap:12px">
                        <div style="width:40px;height:40px;border-radius:50%;background:var(--secondary);color:white;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;flex-shrink:0">
                            FA
                        </div>
                        <div style="flex:1;min-width:0">
                            <div style="display:flex;justify-content:space-between;margin-bottom:4px">
                                <strong>Finance Office</strong>
                                <small style="color:#aaa">{{ $msg->created_at->diffForHumans() }}</small>
                            </div>
                            <div style="font-weight:500;margin-bottom:4px">{{ $msg->subject }}</div>
                            <div style="color:#5f6368;font-size:.9rem">{{ $msg->body }}</div>
                        </div>
                    </div>
                </div>
                @empty
                <div style="text-align:center;color:#aaa;padding:32px">No messages from finance yet.</div>
                @endforelse
            </div>
        </div>

        {{-- Sent messages --}}
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-paper-plane" style="margin-right:8px;color:#5f6368"></i>My Sent Messages</h3>
                <span class="badge badge-primary">{{ $sent->count() }}</span>
            </div>
            <div class="card-body" style="padding:0">
                @forelse($sent as $msg)
                <div style="padding:14px 20px;border-bottom:1px solid var(--border)">
                    <div style="display:flex;justify-content:space-between;margin-bottom:4px">
                        <strong>To: Finance Office</strong>
                        <small style="color:#aaa">{{ $msg->created_at->diffForHumans() }}</small>
                    </div>
                    <div style="font-weight:500;margin-bottom:4px">{{ $msg->subject }}</div>
                    <div style="color:#5f6368;font-size:.85rem">{{ Str::limit($msg->body, 100) }}</div>
                </div>
                @empty
                <div style="text-align:center;color:#aaa;padding:32px">No sent messages.</div>
                @endforelse
            </div>
        </div>
    </div>

</div>
@endsection