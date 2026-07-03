@section('content')
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-plus"></i> Compose New Message</h3>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('finance.messages.send') }}">
            @csrf
            <div class="form-group mb-3">
                <label for="receiver_id" class="form-label">Student <span class="text-danger">*</span></label>
                <select name="receiver_id" id="receiver_id" class="form-control" required>
                    <option value="">Select Student...</option>
                    @foreach($students as $student)
                        <option value="{{ $student->id }}">{{ $student->student_id }} - {{ $student->name }} ({{ $student->email }})</option>
                    @endforeach
                </select>
                @error('receiver_id') <div class="text-danger">{{ $message }}</div> @enderror
            </div>
            <div class="form-group mb-3">
                <label for="subject" class="form-label">Subject <span class="text-danger">*</span></label>
                <input type="text" name="subject" id="subject" class="form-control" required max="255">
                @error('subject') <div class="text-danger">{{ $message }}</div> @enderror
            </div>
            <div class="form-group mb-3">
                <label for="body" class="form-label">Message <span class="text-danger">*</span></label>
                <textarea name="body" id="body" rows="6" class="form-control" required></textarea>
                @error('body') <div class="text-danger">{{ $message }}</div> @enderror
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-paper-plane"></i> Send Message
            </button>
            <a href="{{ route('finance.messages') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Messages
            </a>
        </form>
    </div>
</div>
@endsection
