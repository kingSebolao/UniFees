@extends('layouts.app')

@section('title', 'Messages')
@section('page-title', 'Student Messages')

@section('sidebar')
<div class="nav-section">
    <div class="nav-section-title">Finance</div>
    <a href="{{ route('finance.dashboard') }}" class="nav-link">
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
    <a href="{{ route('finance.messages') }}" class="nav-link active">
        <i class="fas fa-comments"></i><span>Messages</span>
        @php
            $unreadCount = \App\Models\Message::where('receiver_email', Auth::user()->email)->whereNull('parent_id')->where('is_read', false)->count();
        @endphp
        @if($unreadCount > 0)
            <span class="badge">{{ $unreadCount }}</span>
        @endif
    </a>
</div>
@endsection

@section('content')

{{-- Display status messages --}}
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

{{-- Compose New Message Section --}}
<div class="card mb-4">
    <div class="card-header">
        <h3><i class="fas fa-plus"></i> Send New Message to Student</h3>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('finance.messages.send') }}">
            @csrf
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="receiver_email" class="form-label">Select Student <span class="text-danger">*</span></label>
                    <select name="receiver_email" id="receiver_email" class="form-control" required>
                        <option value="">-- Select Student --</option>
                        @foreach($students as $student)
                            <option value="{{ $student->email }}">
                                {{ $student->student_id }} - {{ $student->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="subject" class="form-label">Subject <span class="text-danger">*</span></label>
                    <input type="text" name="subject" id="subject" class="form-control" required maxlength="255" placeholder="Enter message subject">
                </div>
            </div>
            <div class="mb-3">
                <label for="body" class="form-label">Message <span class="text-danger">*</span></label>
                <textarea name="body" id="body" rows="4" class="form-control" required placeholder="Type your message here..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-paper-plane"></i> Send to Student
            </button>
        </form>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">

    {{-- Inbox - Messages FROM students --}}
    <div>
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-inbox" style="margin-right:8px;color:var(--secondary)"></i>Student Messages (Inbox)</h3>
                <span class="badge badge-success">{{ $received->count() }} total</span>
            </div>
            <div class="card-body" style="padding:0">
                @forelse($received as $msg)
                <div style="padding:16px 20px;border-bottom:1px solid var(--border); {{ !$msg->is_read ? 'background: #e8f0fe;' : '' }}">
                    <div style="display:flex;gap:12px;align-items:flex-start">
                        <div style="width:45px;height:45px;border-radius:50%;background:linear-gradient(135deg, #667eea 0%, #764ba2 100%);color:white;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1rem;flex-shrink:0">
                            {{ strtoupper(substr($msg->sender->name ?? 'S', 0, 2)) }}
                        </div>
                        <div style="flex:1;min-width:0">
                            <div style="display:flex;justify-content:space-between;margin-bottom:6px;flex-wrap:wrap;">
                                <strong style="font-size:1rem">{{ $msg->sender->name ?? 'Unknown Student' }}</strong>
                                <small style="color:#aaa">{{ $msg->created_at->format('M d, Y H:i') }}</small>
                            </div>
                            
                            {{-- Reply Status Badge --}}
                            <div style="margin-bottom:8px;">
                                @if($msg->has_reply)
                                    <span class="badge" style="background: #e6f4ea; color: #137333;">
                                        <i class="fas fa-check-circle"></i> Replied
                                    </span>
                                @else
                                    <span class="badge" style="background: #fef7e0; color: #b45f06;">
                                        <i class="fas fa-clock"></i> Awaiting Reply
                                    </span>
                                @endif
                            </div>
                            
                            <div style="margin-bottom:8px;">
                                <span class="badge badge-primary">Subject:</span>
                                <strong>{{ $msg->subject }}</strong>
                            </div>
                            <div style="color:#5f6368;font-size:.9rem;margin-bottom:15px;padding:12px;background:#f8f9fa;border-radius:8px;line-height:1.5;">
                                {{ $msg->body }}
                            </div>
                            
                            {{-- Display attachment if exists --}}
                            @if($msg->attachment_path)
                            <div style="margin-bottom:15px;padding:10px;background:#e8f0fe;border-radius:8px;">
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <i class="fas fa-paperclip" style="color:var(--primary);"></i>
                                    <span style="font-size:0.85rem;">Attachment: 
                                        <strong>{{ basename($msg->attachment_path) }}</strong>
                                    </span>
                                    <a href="{{ route('finance.message.download', $msg) }}" class="btn btn-sm btn-outline-primary" style="margin-left:auto;">
                                        <i class="fas fa-download"></i> Download
                                    </a>
                                </div>
                            </div>
                            @endif
                            
                            {{-- Reply Form - Only show if not already replied --}}
                            @if(!$msg->has_reply)
                            <details style="margin-top:10px;">
                                <summary style="cursor:pointer;color:white;background:var(--primary);padding:8px 15px;border-radius:6px;display:inline-block;font-size:0.85rem;">
                                    <i class="fas fa-reply"></i> Reply to Student
                                </summary>
                                <form method="POST" action="{{ route('finance.message.reply') }}" style="margin-top:15px;">
                                    @csrf
                                    <input type="hidden" name="message_id" value="{{ $msg->id }}">
                                    <div class="form-group mb-2">
                                        <label>Subject</label>
                                        <input type="text" name="subject" class="form-control" value="Re: {{ $msg->subject }}" required>
                                    </div>
                                    <div class="form-group mb-2">
                                        <label>Your Reply</label>
                                        <textarea name="reply_body" class="form-control" rows="3" placeholder="Type your reply here..." required></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="fas fa-paper-plane"></i> Send Reply
                                    </button>
                                </form>
                            </details>
                            @else
                            <div style="margin-top:10px;padding:8px;background:#e6f4ea;border-radius:6px;font-size:0.85rem;">
                                <i class="fas fa-check-circle" style="color:#137333;"></i>
                                You have already replied to this message.
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
                @empty
                <div style="text-align:center;color:#aaa;padding:50px 20px;">
                    <i class="fas fa-inbox fa-4x mb-3" style="opacity: 0.3;"></i>
                    <p style="font-size:1.1rem;">No messages from students yet.</p>
                    <p class="small text-muted">When students send you messages, they will appear here.</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Sent Messages - Replies sent to students --}}
    <div>
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-paper-plane" style="margin-right:8px;color:#5f6368"></i>Sent Messages</h3>
                <span class="badge badge-primary">{{ $sent->count() }} total</span>
            </div>
            <div class="card-body" style="padding:0">
                @forelse($sent as $msg)
                <div style="padding:14px 20px;border-bottom:1px solid var(--border)">
                    <div style="display:flex;justify-content:space-between;margin-bottom:6px;">
                        <strong style="font-size:.9rem">To: {{ $msg->receiver->name ?? 'Student' }}</strong>
                        <small style="color:#aaa">{{ $msg->created_at->diffForHumans() }}</small>
                    </div>
                    <div style="margin-bottom:6px;">
                        <span class="badge badge-secondary">Subject:</span>
                        <span>{{ $msg->subject }}</span>
                    </div>
                    <div style="color:#5f6368;font-size:.85rem;margin-top:8px;padding:8px;background:#f8f9fa;border-radius:6px;">
                        {{ Str::limit($msg->body, 120) }}
                    </div>
                </div>
                @empty
                <div style="text-align:center;color:#aaa;padding:50px 20px;">
                    <i class="fas fa-paper-plane fa-4x mb-3" style="opacity: 0.3;"></i>
                    <p style="font-size:1.1rem;">No sent messages yet.</p>
                    <p class="small text-muted">Your replies to students will appear here.</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>

</div>

<style>
    details summary {
        list-style: none;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    details summary::-webkit-details-marker {
        display: none;
    }
    summary:hover {
        opacity: 0.9;
        transform: translateY(-1px);
    }
    .btn-group {
        display: flex;
        gap: 5px;
    }
    .alert {
        padding: 15px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
    }
    .alert-success {
        background: #e6f4ea;
        border-left: 4px solid #34a853;
        color: #137333;
    }
    .alert-danger {
        background: #fce8e6;
        border-left: 4px solid #ea4335;
        color: #c5221f;
    }
</style>
@endsection