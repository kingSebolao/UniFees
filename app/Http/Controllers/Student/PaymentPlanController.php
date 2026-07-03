<?php
namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Models\Enrollment;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\PaymentPlan;
use App\Models\Installment;
use App\Models\ActivityLog;
use App\Models\Notification;
use App\Models\User;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class PaymentPlanController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function getFaculties()
    {
        $faculties = Faculty::where('is_active', true)->get(['code', 'name']);
        return response()->json($faculties);
    }

    public function getProgramsByFaculty($facultyCode)
    {
        $programs = Program::where('faculty_code', $facultyCode)
            ->where('is_active', true)
            ->get(['code', 'name']);
        
        return response()->json($programs);
    }

    public function selectCourses()
    {
        $user = Auth::user();
        $semester = Semester::getActive();
        $programs = Program::with('faculty')->whereHas('faculty')->get(['code', 'name', 'faculty_code']);
        $faculties = Faculty::where('is_active', true)->get(['code', 'name']);

        if (!$semester) {
            return redirect()->route('student.dashboard')
                ->with('error', 'No active semester available. Contact administration.');
        }

        $existingPlan = PaymentPlan::where('student_email', $user->email)
            ->where('semester_name', $semester->name)
            ->first();
            
        if ($existingPlan) {
            return redirect()->route('student.payment-plan.show', $existingPlan)
                ->with('info', 'You already have a payment plan for this semester.');
        }

        $availableCourses = $user->getAvailableCoursesForSemester($semester->name);
        $enrolledCourseIds = Enrollment::where('student_email', $user->email)
            ->where('semester_name', $semester->name)
            ->pluck('course_code')
            ->toArray();

        $currentLevel = $user->current_level ?? '100';

        return view('student.select-courses', compact('semester', 'availableCourses', 'enrolledCourseIds', 'programs', 'currentLevel', 'faculties'));
    }

    public function storeCourses(Request $request)
    {
        $request->validate([
            'courses' => 'required|array|min:1|max:6',
            'courses.*' => 'exists:courses,course_code',
            'program_code' => 'required|exists:programs,code'
        ]);

        $user = Auth::user();
        $semester = Semester::getActive();

        if (!$semester) {
            return back()->with('error', 'No active semester found.');
        }

        $existingEnrollments = Enrollment::where('student_email', $user->email)
            ->where('semester_name', $semester->name)
            ->exists();
            
        if ($existingEnrollments) {
            return back()->with('error', 'You already have course enrollments for this semester.');
        }

        session(['selected_program_code' => $request->program_code]);

        foreach ($request->courses as $courseCode) {
            Enrollment::create([
                'student_email' => $user->email,
                'course_code' => $courseCode,
                'semester_name' => $semester->name,
                'status' => 'enrolled',
                'enrollment_date' => now(),
            ]);
        }

        ActivityLog::record('COURSE_ENROLLMENT', 'Enrollment', "Enrolled in " . count($request->courses) . " courses for {$semester->name}");

        return redirect()->route('student.payment-plan.create')
            ->with('success', count($request->courses) . ' courses enrolled successfully. Proceed to payment plan.');
    }

    public function create()
    {
        $user = Auth::user();
        $semester = Semester::getActive();

        if (!$semester) {
            return redirect()->route('student.dashboard')->with('error', 'No active semester.');
        }

        $existingPlan = PaymentPlan::where('student_email', $user->email)
            ->where('semester_name', $semester->name)
            ->first();

        if ($existingPlan) {
            return redirect()->route('student.payment-plan.show', $existingPlan)
                ->with('info', 'You already have a payment plan for this semester.');
        }

        $enrollments = Enrollment::where('student_email', $user->email)
            ->where('semester_name', $semester->name)
            ->with('course')
            ->get();

        if ($enrollments->isEmpty()) {
            return redirect()->route('student.courses.select')
                ->with('error', 'Please select courses first.');
        }

        $totalFees = 0;
        foreach ($enrollments as $enrollment) {
            $totalFees += (float) ($enrollment->course->fee ?? 0);
        }
        $totalFees = round($totalFees, 2, PHP_ROUND_HALF_UP);
        
        $balance = $user->balanceForSemester($semester->name);

        $selectedProgramCode = session('selected_program_code');
        $selectedProgramName = $selectedProgramCode 
            ? Program::where('code', $selectedProgramCode)->first()?->name 
            : ($user->program_code ? $user->program?->name ?? '' : '');

        $selectedProgramCode = session('selected_program_code') ?: $user->program_code;

        $plan = null;

        return view('student.payment_plan', compact(
            'user', 'semester', 'enrollments', 'totalFees', 'balance', 
            'selectedProgramName', 'selectedProgramCode', 'plan'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'program_code' => 'nullable|exists:programs,code',
            'student_signature' => 'required|string|max:255',
            'terms_agreed' => 'required|accepted',
            'student_level' => 'nullable|string|max:10',
        ]);

        $user = Auth::user();
        $semester = Semester::getActive();

        $existingPlan = PaymentPlan::where('student_email', $user->email)
            ->where('semester_name', $semester->name)
            ->first();

        if ($existingPlan) {
            return redirect()->route('student.payment-plan.show', $existingPlan)
                ->with('error', 'A payment plan already exists for this semester.');
        }

        $enrollments = Enrollment::where('student_email', $user->email)
            ->where('semester_name', $semester->name)->with('course')->get();
        
        if ($enrollments->isEmpty()) {
            return redirect()->route('student.courses.select')
                ->with('error', 'No courses selected for this semester.');
        }
        
        $totalFees = 0;
        foreach ($enrollments as $enrollment) {
            $totalFees += (float) ($enrollment->course->fee ?? 0);
        }
        $totalFees = round($totalFees, 2, PHP_ROUND_HALF_UP);

        $programCode = $request->input('program_code') ?: session('selected_program_code') ?: $user->program_code;
        if ($programCode && !empty($programCode)) {
            $user->update(['program_code' => $programCode]);
            session()->forget('selected_program_code');
        }

        if ($request->student_level) {
            $user->update(['current_level' => $request->student_level]);
        }

        $plan = PaymentPlan::create([
            'plan_reference' => null,
            'student_email' => $user->email,
            'semester_name' => $semester->name,
            'number_of_installments' => 1,
            'total_fees' => $totalFees,
            'installment_amount' => $totalFees,
            'first_installment_date' => null,
            'status' => 'active',
            'signed_at' => now(),
            'student_signature' => $request->student_signature,
            'terms_agreed' => true,
        ]);

        Installment::create([
            'plan_reference' => $plan->plan_reference,
            'installment_number' => 1,
            'amount' => $totalFees,
            'due_date' => Carbon::now()->addMonths(6),
            'status' => 'pending',
        ]);

        ActivityLog::record('PAYMENT_PLAN_CREATED', 'Payment', "Created payment plan {$plan->plan_reference} for {$semester->name} for P" . number_format($totalFees, 2));

        $financeStaff = User::where('role', 'finance')->where('status', 'active')->first();
        if ($financeStaff) {
            Notification::create([
                'user_email' => $financeStaff->email,
                'title' => 'New Payment Plan Created',
                'message' => "{$user->name} created payment plan {$plan->plan_reference} for {$semester->name}",
                'type' => 'payment_plan',
            ]);
        }

        return redirect()->route('student.payment-plan.show', $plan)
            ->with('success', 'Payment plan created successfully for ' . $semester->name . '! You can now download your agreement.');
    }

    public function index()
    {
        $user = Auth::user();
        $plans = PaymentPlan::where('student_email', $user->email)
            ->with('semester', 'installments')
            ->latest()
            ->get();

        $activeSemester = Semester::getActive();
        
        $canCreateNewPlan = false;
        if ($activeSemester) {
            $existingPlanForActiveSemester = PaymentPlan::where('student_email', $user->email)
                ->where('semester_name', $activeSemester->name)
                ->exists();
            $canCreateNewPlan = !$existingPlanForActiveSemester;
        }
        
        return view('student.payment_plan_index', compact('user', 'plans', 'activeSemester', 'canCreateNewPlan'));
    }

    public function show(PaymentPlan $plan)
    {
        if ($plan->student_email !== Auth::user()->email) {
            abort(403, 'Access denied.');
        }
        
        $plan->load(['installments', 'user', 'semester']);
        $enrollments = Enrollment::where('student_email', $plan->student_email)
            ->where('semester_name', $plan->semester_name)
            ->with('course')
            ->get();

        $user = $plan->user;
        
        $totalFees = 0;
        foreach ($enrollments as $enrollment) {
            $totalFees += (float) ($enrollment->course->fee ?? 0);
        }
        $totalFees = round($totalFees, 2, PHP_ROUND_HALF_UP);
        
        $semester = $plan->semester;
        
        return view('student.payment_plan', compact('plan', 'enrollments', 'user', 'totalFees', 'semester'));
    }

    public function print(PaymentPlan $plan)
    {
        if ($plan->student_email !== Auth::user()->email) {
            abort(403, 'Access denied.');
        }
        
        $plan->load(['installments', 'user', 'semester']);
        $enrollments = Enrollment::where('student_email', $plan->student_email)
            ->where('semester_name', $plan->semester_name)
            ->with('course')
            ->get();

        $totalFees = 0;
        foreach ($enrollments as $enrollment) {
            $totalFees += (float) ($enrollment->course->fee ?? 0);
        }
        $totalFees = round($totalFees, 2, PHP_ROUND_HALF_UP);
        
        $totalPaid = Payment::where('student_email', $plan->student_email)
            ->where('semester_name', $plan->semester_name)
            ->where('status', 'confirmed')
            ->sum('amount');
        $totalPaid = round($totalPaid, 2, PHP_ROUND_HALF_UP);
        $remainingBalance = round(max(0, $totalFees - $totalPaid), 2, PHP_ROUND_HALF_UP);

        return view('student.print', compact('plan', 'enrollments', 'totalFees', 'totalPaid', 'remainingBalance'));
    }

    /**
     * Download payment plan as PDF
     * 
     * @param PaymentPlan $plan
     * @return \Illuminate\Http\Response
     */
    public function download(PaymentPlan $plan)
    {
        if ($plan->student_email !== Auth::user()->email) {
            abort(403, 'Access denied.');
        }
        
        $plan->load(['installments', 'user', 'semester']);
        $enrollments = Enrollment::where('student_email', $plan->student_email)
            ->where('semester_name', $plan->semester_name)
            ->with('course')
            ->get();

        $totalFees = 0;
        foreach ($enrollments as $enrollment) {
            $totalFees += (float) ($enrollment->course->fee ?? 0);
        }
        $totalFees = round($totalFees, 2, PHP_ROUND_HALF_UP);
        
        $totalPaid = Payment::where('student_email', $plan->student_email)
            ->where('semester_name', $plan->semester_name)
            ->where('status', 'confirmed')
            ->sum('amount');
        $totalPaid = round($totalPaid, 2, PHP_ROUND_HALF_UP);
        $remainingBalance = round(max(0, $totalFees - $totalPaid), 2, PHP_ROUND_HALF_UP);

        $pdf = Pdf::loadView('student.pdf', compact('plan', 'enrollments', 'totalFees', 'totalPaid', 'remainingBalance'));
        $pdf->setPaper('a4', 'portrait');
        
        return $pdf->download('payment_plan_' . $plan->plan_reference . '.pdf');
    }

    public function getCoursesByProgram(Request $request, $programCode)
    {
        $semester = Semester::getActive();
        if (!$semester) {
            return response()->json([]);
        }

        $user = Auth::user();

        $courses = Course::where('is_active', true)
            ->where(function($q) use ($programCode) {
                $q->where('program_code', $programCode)
                  ->orWhereNull('program_code');
            })
            ->whereHas('semesters', function($q) use ($semester) {
                $q->where('semester_name', $semester->name)
                  ->where('course_semester.is_open', true);
            })
            ->whereDoesntHave('enrollments', function($q) use ($user, $semester) {
                $q->where('student_email', $user->email)
                  ->where('semester_name', $semester->name);
            })
            ->select('course_code', 'course_name', 'fee')
            ->get()
            ->map(function($course) {
                $course->fee = round((float) $course->fee, 2, PHP_ROUND_HALF_UP);
                return $course;
            });

        return response()->json($courses);
    }
}