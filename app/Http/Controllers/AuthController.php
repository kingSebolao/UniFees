<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ActivityLog;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Mail\PasswordResetMail;

class AuthController extends Controller
{
    /**
     * Display login form. Redirect authenticated users to role-specific dashboard.
     * 
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user()->role);
        }
        return view('auth.login');
    }

    /**
     * Display registration form. Redirect authenticated users to role-specific dashboard.
     * 
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function showRegister()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user()->role);
        }
        return view('auth.register');
    }

    /**
     * Handle student registration: create pending user, notify admins, log activity.
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'student_id' => 'required|string|unique:users,student_id|max:50',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|min:8|confirmed',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['role'] = 'student';
        $validated['status'] = 'pending';

        $user = User::create($validated);

        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            Notification::create([
                'user_email' => $admin->email,
                'type' => 'new_registration',
                'title' => 'New Student Registration',
                'message' => "{$user->name} ({$user->student_id}) has registered and awaits approval.",
            ]);
        }

        ActivityLog::record('REGISTER', 'Authentication', "New registration: {$user->email}");

        return redirect()->route('login')
            ->with('success', 'Registration successful! Your account is pending admin approval.');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();

            if ($user->status === 'pending') {
                Auth::logout();
                return back()->withErrors(['email' => 'Your account is pending admin approval.']);
            }

            if (in_array($user->status, ['inactive', 'rejected'])) {
                Auth::logout();
                return back()->withErrors(['email' => 'Your account has been ' . strtolower($user->status) . '. Contact the administrator.']);
            }

            ActivityLog::record('LOGIN', 'Authentication', "User {$user->name} logged in");

            return $this->redirectByRole($user->role);
        }

        return back()->withErrors(['email' => 'The provided credentials do not match our records.'])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            ActivityLog::record('LOGOUT', 'Authentication', 'User ' . Auth::user()->name . ' logged out');
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('success', 'You have been logged out successfully.');
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email|exists:users,email']);

        $user = User::where('email', $request->email)->first();

        if ($user->role === 'admin') {
            return back()->withErrors(['email' => 'Password reset for admin accounts must be done by another admin.']);
        }

        $token = Str::random(60);
        $user->update([
            'reset_token' => $token,
            'reset_token_expires_at' => now()->addHours(24),
        ]);

        Mail::to($user->email)->send(new PasswordResetMail($user, $token));

        return back()->with('success', 'Password reset link sent to your email.');
    }

    public function showResetPassword($token)
    {
        $user = User::where('reset_token', $token)
            ->where('reset_token_expires_at', '>', now())->first();

        if (!$user) {
            return redirect()->route('login')->with('error', 'Invalid or expired reset token.');
        }

        return view('auth.reset-password', ['token' => $token]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'password' => 'required|min:8|confirmed',
        ]);

        $user = User::where('reset_token', $request->token)
            ->where('reset_token_expires_at', '>', now())->first();

        if (!$user) {
            return back()->withErrors(['token' => 'Invalid or expired reset token.']);
        }

        $user->update([
            'password' => Hash::make($request->password),
            'reset_token' => null,
            'reset_token_expires_at' => null,
        ]);

        ActivityLog::record('PASSWORD_RESET', 'Authentication', "Password reset: {$user->email}");

        return redirect()->route('login')->with('success', 'Password reset successfully. You can now log in.');
    }

    private function redirectByRole(string $role)
    {
        return match ($role) {
            'admin' => redirect()->route('admin.dashboard'),
            'finance' => redirect()->route('finance.dashboard'),
            'student' => redirect()->route('student.dashboard'),
            default => redirect()->route('login'),
        };
    }
}