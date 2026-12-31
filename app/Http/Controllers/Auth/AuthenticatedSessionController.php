<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\DemoLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'devLogin' => app()->environment('local'),
            'demo' => DemoLogin::credentials(),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): \Symfony\Component\HttpFoundation\Response
    {
        $request->authenticate();

        // التحقق من أن المستخدم نشط
        $user = Auth::user();
        if (!$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            
            return back()->withErrors([
                'email' => 'تم إلغاء تفعيل حسابك. يرجى التواصل مع الإدارة.',
            ]);
        }

        $request->session()->regenerate();

        // Full page visit: the intended URL may still be a Blade page during the migration.
        return Inertia::location(redirect()->intended(route('dashboard', absolute: false))->getTargetUrl());
    }

    /** One click on the login page signs in to the demo account, while LOGIN_DEMO_AUTOFILL is on. */
    public function demo(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        abort_unless(DemoLogin::enabled(), 404);

        $user = DemoLogin::user();
        if ($user === null) {
            return back()->withErrors(['email' => 'الحساب التجريبي غير متاح الآن.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return Inertia::location(redirect()->intended(route('dashboard', absolute: false))->getTargetUrl());
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
