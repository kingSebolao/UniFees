<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Student\PaymentPlanController as StudentPaymentPlanController;
use App\Http\Controllers\Admin\CourseController;

// Public routes
Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Password reset routes
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

// Protected routes
Route::middleware(['auth'])->group(function () {
    
    // Student routes
    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('/dashboard', [StudentController::class, 'dashboard'])->name('dashboard');
        Route::get('/messages', [StudentController::class, 'messages'])->name('messages');
        Route::post('/messages', [StudentController::class, 'sendMessage'])->name('messages.send');
        Route::patch('/notifications/{notification}/read', [StudentController::class, 'markNotificationRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [StudentController::class, 'markAllNotificationsRead'])->name('notifications.readAll');
        
        // API routes for loading faculties and programs
        Route::get('/faculties', [StudentPaymentPlanController::class, 'getFaculties'])->name('faculties');
        Route::get('/faculties/{facultyCode}/programs', [StudentPaymentPlanController::class, 'getProgramsByFaculty'])->name('faculties.programs');
        
        // Payment Plan routes
        Route::get('/courses/select', [StudentPaymentPlanController::class, 'selectCourses'])->name('courses.select');
        Route::post('/courses/select', [StudentPaymentPlanController::class, 'storeCourses'])->name('courses.store');
        Route::get('/payment-plan', [StudentPaymentPlanController::class, 'index'])->name('payment-plan.index');
        Route::get('/payment-plan/create', [StudentPaymentPlanController::class, 'create'])->name('payment-plan.create');
        Route::post('/payment-plan', [StudentPaymentPlanController::class, 'store'])->name('payment-plan.store');
        Route::get('/payment-plan/{plan}', [StudentPaymentPlanController::class, 'show'])->name('payment-plan.show');
        Route::get('/payment-plan/{plan}/print', [StudentPaymentPlanController::class, 'print'])->name('payment-plan.print');
        Route::get('/payment-plan/{plan}/download', [StudentPaymentPlanController::class, 'download'])->name('payment-plan.download');
        Route::get('/programs/{programCode}/courses', [StudentPaymentPlanController::class, 'getCoursesByProgram'])->name('programs.courses');
    });

    // Finance routes
    Route::middleware('role:finance')->prefix('finance')->name('finance.')->group(function () {
        Route::get('/dashboard', [FinanceController::class, 'dashboard'])->name('dashboard');
        Route::get('/students', [FinanceController::class, 'students'])->name('students');
        Route::get('/payment-plan-ref/{studentEmail}', [FinanceController::class, 'paymentPlanReference'])->name('payment-plan.ref');
        Route::post('/payments', [FinanceController::class, 'recordPayment'])->name('payments.store');
        Route::get('/messages', [FinanceController::class, 'messages'])->name('messages');
        Route::post('/messages/send', [FinanceController::class, 'sendMessage'])->name('messages.send');
        Route::post('/messages/reply', [FinanceController::class, 'replyMessage'])->name('message.reply');
        // IMPORTANT: This route name must match what's in the view - 'finance.message.download'
        Route::get('/messages/{message}/download', [FinanceController::class, 'downloadAttachment'])->name('message.download');
        Route::get('/course-fees', [FinanceController::class, 'courseFees'])->name('courseFees');
        Route::patch('/courses/{course}/fee', [FinanceController::class, 'updateCourseFee'])->name('courses.fee.update');
    });

    // Admin routes
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::post('/users/{user}/toggle', [AdminController::class, 'toggleStatus'])->name('users.toggle');
        Route::post('/users/{user}/approve', [AdminController::class, 'approveUser'])->name('users.approve');
        Route::post('/users/{user}/reject', [AdminController::class, 'rejectUser'])->name('users.reject');
        Route::get('/pending-registrations', [AdminController::class, 'pendingRegistrations'])->name('pendingRegistrations');
        Route::get('/pending', [AdminController::class, 'pendingRegistrations'])->name('pending');
        Route::get('/semesters', [AdminController::class, 'semesters'])->name('semesters');
        Route::post('/semesters', [AdminController::class, 'storeSemester'])->name('semesters.store');
        Route::post('/semesters/{semester}/toggle', [AdminController::class, 'toggleSemester'])->name('semesters.toggle');
        Route::get('/logs', [AdminController::class, 'logs'])->name('logs');
        
        // Course management routes
        Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
        Route::post('/courses', [CourseController::class, 'store'])->name('courses.store');
        Route::put('/courses/{course}', [CourseController::class, 'update'])->name('courses.update');
        Route::post('/courses/bulk-update-fee', [CourseController::class, 'bulkUpdateFee'])->name('courses.bulk-update-fee');
        Route::post('/courses/{course}/toggle', [CourseController::class, 'toggleStatus'])->name('courses.toggle');
        Route::get('/faculties/{facultyCode}/programs', [CourseController::class, 'getPrograms'])->name('faculties.programs');
    });
});