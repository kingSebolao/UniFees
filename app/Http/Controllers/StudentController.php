<?php
namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Semester;
use App\Models\User;
use App\Models\ActivityLog;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class StudentController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:student');
    }

    public function dashboard()
    {
        $user = Auth::user();
        $semester = Semester::getActive();

        $totalFees = 0;
        $totalPaid = 0;
        $balance = 0;
        $paymentPct = 0;
        $enrollments = collect();
        $payments = collect();

        if ($semester) {
            $enrollments = Enrollment::where('student_email', $user->email)
                ->where('semester_name', $semester->name)
                ->with('course')->get();

            $payments = Payment::where('student_email', $user->email)
                ->where('semester_name', $semester->name)
                ->latest()->get();

            $totalFees = $enrollments->sum(fn($e) => $e->course->fee ?? 0);
            $totalPaid = $payments->where('status', 'confirmed')->sum('amount');
            $balance = $totalFees - $totalPaid;
            $paymentPct = $totalFees > 0 ? min(100, round(($totalPaid / $totalFees) * 100, 1)) : 0;
        }

        $notifications = Notification::where('user_email', $user->email)
            ->where('is_read', false)->latest()->take(5)->get();
        $unreadNotifications = Notification::where('user_email', $user->email)->where('is_read', false)->count();
        $unreadMessages = Message::where('receiver_email', $user->email)
            ->where('is_read', false)->count();

        return view('student.dashboard', compact(
            'user', 'semester',
            'totalFees', 'totalPaid', 'balance', 'paymentPct',
            'enrollments', 'payments',
            'notifications', 'unreadNotifications', 'unreadMessages'
        ));
    }

    public function messages()
    {
        $user = Auth::user();
        $received = Message::where('receiver_email', $user->email)->with('sender')->latest()->get();
        $sent = Message::where('sender_email', $user->email)->with('receiver')->latest()->get();

        Message::where('receiver_email', $user->email)
            ->where('is_read', false)->update(['is_read' => true, 'read_at' => now()]);

        return view('student.messages', compact('received', 'sent'));
    }

    /**
     * Send a message to finance staff - FIXED VERSION
     */
    public function sendMessage(Request $request)
    {
        try {
            $validated = $request->validate([
                'subject' => 'required|string|max:255',
                'body' => 'required|string',
                'attachment' => 'nullable|file|max:10240',
            ]);

            // Get all finance staff
            $financeStaff = User::where('role', 'finance')->where('status', 'active')->get();

            if ($financeStaff->isEmpty()) {
                return back()->with('error', 'No finance staff available at the moment.');
            }

            // Store attachment if exists
            $attachmentPath = null;
            if ($request->hasFile('attachment')) {
                $attachmentPath = $request->file('attachment')->store('message_attachments', 'public');
            }

            // Create message for each finance staff member
            $messagesCreated = 0;
            foreach ($financeStaff as $staff) {
                $message = Message::create([
                    'sender_email' => Auth::user()->email,
                    'receiver_email' => $staff->email,
                    'subject' => $validated['subject'],
                    'body' => $validated['body'],
                    'attachment_path' => $attachmentPath,
                    'is_read' => false,
                ]);
                $messagesCreated++;
                
                // Create notification for finance staff
                Notification::create([
                    'user_email' => $staff->email,
                    'type' => 'new_message',
                    'title' => 'New Message from Student',
                    'message' => Auth::user()->name . ' sent: ' . $validated['subject'],
                    'is_read' => false,
                ]);
            }

            ActivityLog::record('SEND_MESSAGE', 'Messaging', "Student sent message: {$validated['subject']}");

            return back()->with('success', 'Your message has been sent to finance staff.');

        } catch (\Exception $e) {
            \Log::error('Student sendMessage error: ' . $e->getMessage());
            return back()->with('error', 'Failed to send message: ' . $e->getMessage());
        }
    }

    public function markNotificationRead(Notification $notification)
    {
        if ($notification->user_email !== Auth::user()->email) abort(403);
        $notification->update(['is_read' => true]);
        return back();
    }

    public function markAllNotificationsRead()
    {
        Notification::where('user_email', Auth::user()->email)
            ->where('is_read', false)->update(['is_read' => true]);
        return back()->with('success', 'All notifications marked as read.');
    }
}