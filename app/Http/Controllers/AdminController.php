<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Semester;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\PaymentPlan;
use App\Models\ActivityLog;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    /**
     * Apply authentication and admin role middleware to all methods.
     */
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin');
    }

    /**
     * Display admin dashboard with key statistics: active students, pending registrations,
     * outstanding fees for active semester, recent activity logs.
     * 
     * @return \Illuminate\View\View
     */
    public function dashboard()
    {
        $activeSemester = Semester::where('is_active', true)->first();
        
        $activeStudents = User::where('role', 'student')->where('status', 'active')->count();
        $pendingUsers = User::where('role', 'student')->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get();
        $pendingCount = $pendingUsers->count();
        
        $totalOutstanding = 0;
        if ($activeSemester) {
            $semesterFees = DB::table('users as u')
                ->join('enrollments as e', 'u.email', '=', 'e.student_email')
                ->join('courses as c', 'e.course_code', '=', 'c.course_code')
                ->where('u.role', 'student')
                ->where('e.semester_name', $activeSemester->name)
                ->sum('c.fee');
                
            $semesterPayments = DB::table('users as u')
                ->join('payments as p', 'u.email', '=', 'p.student_email')
                ->where('u.role', 'student')
                ->where('p.semester_name', $activeSemester->name)
                ->where('p.status', 'confirmed')
                ->sum('p.amount');
                
            $totalOutstanding = max(0, $semesterFees - $semesterPayments);
        }
        
        $collectedThisSemester = $activeSemester ? Payment::where('semester_name', $activeSemester->name)->where('status', 'confirmed')->sum('amount') : 0;
        $recentActivity = ActivityLog::with('user')->latest()->take(5)->get();

        return view('admin.dashboard', compact('activeSemester', 'activeStudents', 'pendingUsers', 'pendingCount', 'totalOutstanding', 'collectedThisSemester', 'recentActivity'));
    }

    /**
     * Display paginated list of users with search/filter by name/email/role/status.
     * 
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function users(Request $request)
    {
        $query = User::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $users = $query->latest()->paginate(15);
        $roles = ['admin', 'finance', 'student'];

        return view('admin.users', compact('users', 'roles'));
    }

    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'student_id' => 'nullable|string|unique:users,student_id|max:50|required_if:role,student',
            'role' => 'required|in:admin,finance,student',
            'password' => 'required|min:8|confirmed',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['status'] = 'active';

        $user = User::create($validated);

        ActivityLog::record('USER_CREATED', 'Admin', "Created user {$user->name} ({$user->email})");

        return back()->with('success', 'User created successfully.');
    }

    public function toggleStatus(User $user)
    {
        if ($user->role === 'admin' && Auth::user()->email !== $user->email && $user->status === 'active') {
            return back()->with('error', 'Cannot deactivate other admins.');
        }

        $user->status = $user->status === 'active' ? 'inactive' : 'active';
        $user->save();

        ActivityLog::record('USER_STATUS_TOGGLE', 'Admin', "Toggled {$user->name} status to " . ucfirst($user->status));

        return back()->with('success', "User status updated to " . ucfirst($user->status) . ".");
    }

    public function approveUser(User $user)
    {
        if ($user->status !== 'pending') {
            return back()->with('error', 'User not pending.');
        }

        $user->update(['status' => 'active']);

        ActivityLog::record('USER_APPROVED', 'Admin', "Approved {$user->name}");

        return back()->with('success', 'User approved.');
    }

    public function rejectUser(User $user)
    {
        if ($user->status !== 'pending') {
            return back()->with('error', 'User not pending.');
        }

        $user->update(['status' => 'rejected']);

        ActivityLog::record('USER_REJECTED', 'Admin', "Rejected {$user->name}");

        return back()->with('success', 'Registration rejected.');
    }

    public function pendingRegistrations()
    {
        $pendingUsers = User::where('role', 'student')->where('status', 'pending')
            ->latest()
            ->get();

        return view('admin.pending-registrations', compact('pendingUsers'));
    }

    public function semesters()
    {
        $semesters = Semester::latest()->get();
        return view('admin.semesters', compact('semesters'));
    }

    public function storeSemester(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'academic_year' => 'required|string|max:20',
            'semester' => 'required|in:1,2,3',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'payment_deadline' => 'required|date|before:end_date',
            'is_active' => 'boolean',
        ]);

        if ($request->boolean('is_active')) {
            Semester::where('is_active', true)->update(['is_active' => false]);
        }

        $validated['registration_deadline'] = $request->registration_deadline ?? $validated['start_date'];
        $validated['is_active'] = $request->boolean('is_active');

        // Ensure unique combination
        $uniqueKey = $validated['academic_year'] . '-' . $validated['semester'];
        if (Semester::where('academic_year', $validated['academic_year'])
                    ->where('semester', $validated['semester'])->exists()) {
            return back()->withErrors(['academic_year' => 'This year-semester combination already exists.']);
        }

        $semester = Semester::create($validated);

        ActivityLog::record('SEMESTER_CREATED', 'Admin', "Created semester {$semester->name}");

        return back()->with('success', 'Semester created.');
    }

    public function toggleSemester(Semester $semester)
    {
        $newStatus = !$semester->is_active;
        if ($newStatus) {
            Semester::where('is_active', true)->update(['is_active' => false]);
        }
        $semester->is_active = $newStatus;
        $semester->save();

        ActivityLog::record('SEMESTER_TOGGLE', 'Admin', "Toggled {$semester->name} to " . ($newStatus ? 'active' : 'inactive'));

        return back()->with('success', 'Semester status updated.');
    }

    public function logs(Request $request)
    {
        $query = ActivityLog::with('user');

        if ($request->filled('search')) {
            $query->where('description', 'like', '%' . $request->search . '%');
        }

        $logs = $query->latest()->paginate(50);

        return view('admin.logs', compact('logs'));
    }
}