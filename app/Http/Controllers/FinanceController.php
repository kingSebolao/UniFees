<?php
namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Payment;
use App\Models\PaymentPlan;
use App\Models\User;
use App\Models\Enrollment;
use App\Models\Semester;
use App\Models\Course;
use App\Models\ActivityLog;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FinanceController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:finance');
    }

    public function dashboard()
    {
        $activeSemester = Semester::getActive();
        $allSemesters = Semester::orderBy('created_at', 'desc')->get();
        
        $selectedSemesterName = request('semester', $activeSemester?->name);
        $selectedSemester = Semester::where('name', $selectedSemesterName)->first();
        
        if (!$selectedSemester && $activeSemester) {
            $selectedSemester = $activeSemester;
            $selectedSemesterName = $activeSemester->name;
        }
        
        $stats = [
            'totalStudents' => 0,
            'totalRevenue' => 0,
            'semesterRevenue' => 0,
            'semesterTotalFees' => 0,
            'totalOutstanding' => 0,
            'fullyPaid' => 0,
            'underpaid' => 0,
            'collectionRate' => 0,
            'recentPayments' => collect(),
            'studentsWithBalance' => collect(),
            'paymentTrends' => [],
        ];
        
        if ($selectedSemester) {
            $students = User::where('role', 'student')
                ->where('status', 'active')
                ->whereHas('enrollments', function($q) use ($selectedSemester) {
                    $q->where('semester_name', $selectedSemester->name);
                })
                ->get();
            
            $stats['totalStudents'] = $students->count();
            
            $semesterTotalFees = 0;
            $semesterTotalPaid = 0;
            $fullyPaid = 0;
            $studentsWithBalance = [];
            
            foreach ($students as $student) {
                $totalFees = $student->totalFeesForSemester($selectedSemester->name);
                $totalPaid = $student->totalPaymentsForSemester($selectedSemester->name);
                $balance = $totalFees - $totalPaid;
                
                $semesterTotalFees += $totalFees;
                $semesterTotalPaid += $totalPaid;
                
                if ($totalFees > 0 && $balance <= 0) {
                    $fullyPaid++;
                } elseif ($balance > 0) {
                    $studentsWithBalance[] = [
                        'student' => $student,
                        'total_fees' => $totalFees,
                        'total_paid' => $totalPaid,
                        'balance' => $balance,
                    ];
                }
            }
            
            $stats['semesterTotalFees'] = round($semesterTotalFees, 2);
            $stats['semesterRevenue'] = round($semesterTotalPaid, 2);
            $stats['totalRevenue'] = round(Payment::where('status', 'confirmed')->sum('amount'), 2);
            $stats['totalOutstanding'] = round(max(0, $stats['semesterTotalFees'] - $stats['semesterRevenue']), 2);
            $stats['fullyPaid'] = $fullyPaid;
            $stats['underpaid'] = $stats['totalStudents'] - $fullyPaid;
            $stats['collectionRate'] = $stats['semesterTotalFees'] > 0 
                ? min(100, round(($stats['semesterRevenue'] / $stats['semesterTotalFees']) * 100, 1))
                : 0;
            
            $stats['recentPayments'] = Payment::with(['user'])
                ->where('status', 'confirmed')
                ->where('semester_name', $selectedSemester->name)
                ->latest()
                ->limit(10)
                ->get();
            
            $stats['studentsWithBalance'] = collect($studentsWithBalance)->sortByDesc('balance')->take(10);
            
            $paymentTrends = [];
            for ($i = 29; $i >= 0; $i--) {
                $date = now()->subDays($i);
                $dailyTotal = Payment::where('semester_name', $selectedSemester->name)
                    ->where('status', 'confirmed')
                    ->whereDate('payment_date', $date->toDateString())
                    ->sum('amount');
                $paymentTrends[] = [
                    'date' => $date->format('M d'),
                    'amount' => round($dailyTotal, 2),
                ];
            }
            $stats['paymentTrends'] = $paymentTrends;
        }
        
        $pendingPayments = Payment::where('status', 'pending')->count();
        
        $semesterSummaries = [];
        foreach ($allSemesters as $semester) {
            $students = User::where('role', 'student')->where('status', 'active')->get();
            $semesterTotal = 0;
            $semesterPaid = 0;
            
            foreach ($students as $student) {
                $semesterTotal += $student->totalFeesForSemester($semester->name);
                $semesterPaid += $student->totalPaymentsForSemester($semester->name);
            }
            
            $semesterSummaries[] = [
                'semester' => $semester,
                'total_fees' => round($semesterTotal, 2),
                'total_paid' => round($semesterPaid, 2),
                'collection_rate' => $semesterTotal > 0 ? min(100, round(($semesterPaid / $semesterTotal) * 100, 1)) : 0,
            ];
        }

        $unreadMessagesCount = Message::where('receiver_email', Auth::user()->email)
            ->where('is_read', false)
            ->count();

        return view('finance.dashboard', compact(
            'activeSemester', 
            'selectedSemester',
            'pendingPayments', 
            'stats',
            'allSemesters',
            'semesterSummaries',
            'unreadMessagesCount'
        ));
    }

    public function students(Request $request)
    {
        $activeSemester = Semester::getActive();
        $selectedSemesterName = $request->get('semester', $activeSemester?->name);
        $selectedSemester = Semester::where('name', $selectedSemesterName)->first();
        
        $query = User::where('role', 'student')->where('status', 'active');

        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%')
                  ->orWhere('student_id', 'like', '%' . $request->search . '%');
            });
        }

        $students = $query->latest()->paginate(20);
        
        foreach ($students as $student) {
            $student->semester_total_fees = $student->totalFeesForSemester($selectedSemesterName);
            $student->semester_total_paid = $student->totalPaymentsForSemester($selectedSemesterName);
            $student->semester_balance = max(0, $student->semester_total_fees - $student->semester_total_paid);
        }

        $allSemesters = Semester::orderBy('created_at', 'desc')->get();

        return view('finance.students', compact('students', 'activeSemester', 'selectedSemester', 'selectedSemesterName', 'allSemesters'));
    }

    public function paymentPlanReference($studentEmail)
    {
        $activeSemester = Semester::getActive();
        $plan = $activeSemester ? PaymentPlan::where('student_email', $studentEmail)
            ->where('semester_name', $activeSemester->name)
            ->first() : null;
        
        return response()->json([
            'reference' => $plan ? $plan->plan_reference : ''
        ]);
    }

    public function recordPayment(Request $request)
    {
        $validated = $request->validate([
            'student_email' => 'required|exists:users,email',
            'semester_name' => 'required|exists:semesters,name',
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'payment_method' => 'required|in:cash,bank_transfer,mobile_money',
            'payment_reference' => 'nullable|string|max:100',
        ]);

        $amountStr = (string) $validated['amount'];
        $amountStr = str_replace(',', '', $amountStr);
        $amount = number_format(round((float) $amountStr, 2, PHP_ROUND_HALF_UP), 2, '.', '');
        
        $semester = Semester::where('name', $validated['semester_name'])->first();
        $user = User::where('email', $validated['student_email'])->first();
        
        $currentBalance = $user->balanceForSemester($semester->name);
        
        if ((float)$amount > (float)$currentBalance && (float)$currentBalance > 0) {
            $excess = (float)$amount - (float)$currentBalance;
            return back()->with('error', "Payment of P " . number_format($amount, 2) . " exceeds the outstanding balance of P " . number_format($currentBalance, 2) . " by P " . number_format($excess, 2) . ". Please adjust the payment amount.");
        }
        
        $ref = $validated['payment_reference'] ?? '';
        if (empty($ref) || Payment::where('payment_reference', $ref)->exists()) {
            do {
                $ref = 'PAY-' . strtoupper(Str::random(12));
            } while (Payment::where('payment_reference', $ref)->exists());
        }

        $payment = Payment::create([
            'payment_reference' => $ref,
            'student_email' => $validated['student_email'],
            'semester_name' => $validated['semester_name'],
            'recorded_by' => Auth::user()->email,
            'amount' => $amount,
            'payment_date' => $validated['payment_date'],
            'payment_method' => $validated['payment_method'],
            'status' => 'confirmed',
        ]);

        $paymentPlan = PaymentPlan::where('student_email', $validated['student_email'])
            ->where('semester_name', $validated['semester_name'])
            ->first();
        
        if ($paymentPlan) {
            $paymentPlan->updateStatusFromPayments();
        }
        
        $newBalance = $user->balanceForSemester($validated['semester_name']);

        ActivityLog::record('PAYMENT_RECORDED', 'Finance', "Recorded payment P{$amount} for {$user->name} for semester {$semester->name}");

        return back()->with('success', "Payment P" . number_format($amount, 2) . " recorded for {$user->name} for {$semester->name}. New balance: P" . number_format($newBalance, 2));
    }

    /**
     * Display messages for finance staff
     * Shows messages received from students and sent to students
     * Also tracks which messages have been replied to
     */
    public function messages()
    {
        try {
            $userEmail = Auth::user()->email;
            
            // Get messages received by this finance staff (from students)
            // Exclude messages that are replies (parent_id is null to get original messages only)
            $received = Message::where('receiver_email', $userEmail)
                ->whereNull('parent_id') // Only get original messages, not replies
                ->with('sender')
                ->orderBy('created_at', 'desc')
                ->get();
            
            // Check which messages have been replied to
            foreach ($received as $message) {
                $hasReply = Message::where('parent_id', $message->id)->exists();
                $message->has_reply = $hasReply;
            }
            
            // Get messages sent by this finance staff (to students)
            $sent = Message::where('sender_email', $userEmail)
                ->with('receiver')
                ->orderBy('created_at', 'desc')
                ->get();
            
            // Get all active students for composing new messages
            $students = User::where('role', 'student')
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['email', 'name', 'student_id']);
            
            // Mark all received messages as read
            Message::where('receiver_email', $userEmail)
                ->where('is_read', false)
                ->update(['is_read' => true, 'read_at' => now()]);
            
            return view('finance.messages', compact('received', 'sent', 'students'));
            
        } catch (\Exception $e) {
            \Log::error('Finance messages error: ' . $e->getMessage());
            return view('finance.messages', [
                'received' => collect(),
                'sent' => collect(),
                'students' => collect(),
            ])->with('error', 'Error loading messages: ' . $e->getMessage());
        }
    }

    /**
     * Download attachment from a message
     */
    public function downloadAttachment($messageId)
    {
        try {
            $message = Message::findOrFail($messageId);
            
            // Check if finance staff is authorized to view this attachment
            // They can view if they are the receiver of the message
            if ($message->receiver_email !== Auth::user()->email) {
                abort(403, 'Unauthorized access.');
            }
            
            if (!$message->attachment_path || !Storage::disk('public')->exists($message->attachment_path)) {
                return back()->with('error', 'Attachment not found.');
            }
            
            return Storage::disk('public')->download($message->attachment_path);
            
        } catch (\Exception $e) {
            \Log::error('Download attachment error: ' . $e->getMessage());
            return back()->with('error', 'Failed to download attachment: ' . $e->getMessage());
        }
    }

    /**
     * Reply to a student message
     */
    public function replyMessage(Request $request)
    {
        try {
            $validated = $request->validate([
                'message_id' => 'required|exists:messages,id',
                'reply_body' => 'required|string|max:1000',
                'subject' => 'nullable|string|max:255',
            ]);

            $originalMessage = Message::findOrFail($validated['message_id']);
            
            // Check if already replied
            $existingReply = Message::where('parent_id', $originalMessage->id)->first();
            if ($existingReply) {
                return back()->with('error', 'You have already replied to this message.');
            }
            
            // Use subject from request or default to "Re: " + original subject
            $replySubject = $request->input('subject', 'Re: ' . $originalMessage->subject);
            
            // Create reply message
            $reply = Message::create([
                'sender_email' => Auth::user()->email,
                'receiver_email' => $originalMessage->sender_email,
                'subject' => $replySubject,
                'body' => $validated['reply_body'],
                'is_read' => false,
                'parent_id' => $originalMessage->id,
            ]);

            // Create notification for the student
            Notification::create([
                'user_email' => $originalMessage->sender_email,
                'type' => 'message_reply',
                'title' => 'Reply to Your Message',
                'message' => 'Finance staff has replied to your message: ' . $originalMessage->subject,
                'is_read' => false,
            ]);

            ActivityLog::record('MESSAGE_REPLIED', 'Finance', "Replied to message from {$originalMessage->sender_email}");

            return back()->with('success', 'Reply sent successfully to student.');

        } catch (\Exception $e) {
            \Log::error('Reply message error: ' . $e->getMessage());
            return back()->with('error', 'Failed to send reply: ' . $e->getMessage());
        }
    }

    /**
     * Send a new message to a student
     */
    public function sendMessage(Request $request)
    {
        try {
            $validated = $request->validate([
                'receiver_email' => ['required', 'exists:users,email'],
                'subject' => 'required|string|max:255',
                'body' => 'required|string|max:1000',
            ]);

            // Verify receiver is a student
            $receiver = User::where('email', $validated['receiver_email'])->first();
            if ($receiver->role !== 'student') {
                return back()->with('error', 'Messages can only be sent to students.');
            }

            $message = Message::create([
                'sender_email' => Auth::user()->email,
                'receiver_email' => $validated['receiver_email'],
                'subject' => $validated['subject'],
                'body' => $validated['body'],
                'is_read' => false,
                'parent_id' => null,
            ]);

            // Create notification for the student
            Notification::create([
                'user_email' => $validated['receiver_email'],
                'type' => 'new_message',
                'title' => 'New Message from Finance',
                'message' => 'You have received a new message from finance: ' . $validated['subject'],
                'is_read' => false,
            ]);

            ActivityLog::record('MESSAGE_SENT', 'Finance', "Sent message to {$validated['receiver_email']}");

            return back()->with('success', 'Message sent successfully to student.');

        } catch (\Exception $e) {
            \Log::error('Send message error: ' . $e->getMessage());
            return back()->with('error', 'Failed to send message: ' . $e->getMessage());
        }
    }

    public function courseFees()
    {
        $courses = Course::with('faculty', 'program')->where('is_active', true)->get();
        return view('finance.course-fees', compact('courses'));
    }

    public function updateCourseFee(Request $request, Course $course)
    {
        $validated = $request->validate([
            'fee' => 'required|numeric|min:0|max:100000',
        ]);

        $oldFee = $course->fee;
        $newFee = number_format(round((float) $validated['fee'], 2, PHP_ROUND_HALF_UP), 2, '.', '');
        
        $course->update(['fee' => $newFee]);

        ActivityLog::record('COURSE_FEE_UPDATE', 'Finance', "Updated {$course->course_code} fee: P{$oldFee} → P{$newFee}");

        return back()->with('success', "Updated {$course->course_code} fee to P" . number_format((float) $newFee, 2));
    }
}