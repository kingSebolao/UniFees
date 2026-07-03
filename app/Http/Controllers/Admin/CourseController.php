<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\Program;
use App\Models\Semester;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

class CourseController extends Controller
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
     * Display paginated courses list with filters by faculty/program/search, for admin management.
     * 
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $faculties = Faculty::where('is_active', true)->get(['code', 'name']);
        $programs = Program::where('is_active', true)->get(['code', 'name']);
        $levels = ['100', '200', '300', '400', '500'];
        
        $courses = Course::with(['faculty', 'program'])
            ->when($request->faculty_code, fn($q) => $q->where('faculty_code', $request->faculty_code))
            ->when($request->program_code, fn($q) => $q->where('program_code', $request->program_code))
            ->when($request->filled('search'), fn($q) => $q->where('course_code', 'like', '%' . $request->search . '%')
                ->orWhere('course_name', 'like', '%' . $request->search . '%'))
            ->latest()
            ->paginate(20);

        return view('admin.courses', compact('courses', 'faculties', 'programs', 'levels'));
    }

    public function getPrograms($facultyCode)
    {
        $programs = Program::where('faculty_code', $facultyCode)
            ->where('is_active', true)
            ->get(['code', 'name']);
        return response()->json($programs);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'faculty_code' => 'required|string|exists:faculties,code',
            'course_code' => 'required|string|max:20|unique:courses',
            'course_name' => 'required|string|max:255',
            'credits' => 'required|numeric|min:1|max:6',
            'fee' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'level' => 'nullable|string|max:10',
            'program_code' => 'nullable|string|exists:programs,code',
        ]);

        $validated['is_active'] = true;

        $course = Course::create($validated);

        $activeSemester = Semester::getActive();
        if ($activeSemester) {
            $course->semesters()->attach($activeSemester->name, ['is_open' => true]);
        }

        ActivityLog::record('COURSE_CREATED', 'Admin', "Created course {$course->course_code}");

        return redirect()->route('admin.courses.index')->with('success', 'Course created.');
    }

    public function update(Request $request, Course $course)
    {
        $validated = $request->validate([
            'faculty_code' => 'required|string|exists:faculties,code',
            'course_code' => 'required|string|max:20|unique:courses,course_code,' . $course->course_code . ',course_code',
            'course_name' => 'required|string|max:255',
            'credits' => 'required|numeric|min:1|max:6',
            'fee' => 'required|numeric|min:0',
            'description' => 'nullable|string',
            'level' => 'nullable|string|max:10',
            'program_code' => 'nullable|string|exists:programs,code',
            'is_active' => 'boolean',
        ]);

        $course->update($validated);

        ActivityLog::record('COURSE_UPDATED', 'Admin', "Updated course {$course->course_code}");

        return redirect()->route('admin.courses.index')->with('success', 'Course updated.');
    }

    public function toggleStatus(Course $course)
    {
        $course->update(['is_active' => !$course->is_active]);

        ActivityLog::record('COURSE_TOGGLE', 'Admin', "Toggled {$course->course_code} to " . ($course->is_active ? 'active' : 'inactive'));

        return back()->with('success', 'Course status updated.');
    }

    public function bulkUpdateFee(Request $request)
    {
        $validated = $request->validate([
            'fee' => 'required|numeric|min:0',
            'faculty_code' => 'nullable|string|exists:faculties,code',
            'program_code' => 'nullable|string|exists:programs,code',
            'level' => 'nullable|string',
        ]);

        $query = Course::query();
        
        if ($request->filled('faculty_code')) {
            $query->where('faculty_code', $request->faculty_code);
        }
        if ($request->filled('program_code')) {
            $query->where('program_code', $request->program_code);
        }
        if ($request->filled('level')) {
            $query->where('level', $request->level);
        }

        $count = $query->update(['fee' => $validated['fee']]);

        ActivityLog::record('BULK_FEE_UPDATE', 'Admin', "Bulk updated {$count} courses to P{$validated['fee']}");

        return back()->with('success', $count . ' courses updated.');
    }
}