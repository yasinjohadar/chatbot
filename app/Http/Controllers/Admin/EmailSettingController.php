<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Swift_TransportException;

class EmailSettingController extends Controller
{
    /**
     * Display email settings
     */
    public function index(): Response
    {
        $settings = EmailSetting::orderBy('created_at', 'desc')->get();
        $activeSettings = EmailSetting::getActive();
        $providers = EmailSetting::getProviderPresets();

        $stats = [
            'total' => $settings->count(),
            'active' => $settings->where('is_active', true)->count(),
            'inactive' => $settings->where('is_active', false)->count(),
            'tested' => $settings->filter(fn ($s) => ! empty($s->test_results))->count(),
        ];

        $providerName = fn (EmailSetting $s) => $providers[$s->provider]['name'] ?? 'مخصص';

        return Inertia::render('Settings/Email/Index', [
            'settings' => $settings->map(fn (EmailSetting $s) => [
                'id' => $s->id,
                'provider' => $s->provider,
                'provider_name' => $providerName($s),
                'mail_host' => $s->mail_host,
                'mail_port' => $s->mail_port,
                'mail_from_address' => $s->mail_from_address,
                'mail_encryption' => strtoupper((string) $s->mail_encryption),
                'is_active' => (bool) $s->is_active,
                'test_status' => $s->test_results ? ($s->test_results['status'] ?? null) : null,
                'last_tested_at' => $s->last_tested_at?->diffForHumans(),
            ])->values(),
            'activeSettings' => $activeSettings ? [
                'provider_name' => $providerName($activeSettings),
                'mail_from_address' => $activeSettings->mail_from_address,
                'mail_encryption' => strtoupper((string) $activeSettings->mail_encryption),
                'last_tested_at' => $activeSettings->last_tested_at?->diffForHumans(),
            ] : null,
            'stats' => $stats,
        ]);
    }

    /**
     * Show create form
     */
    public function create(): Response
    {
        return Inertia::render('Settings/Email/Form', [
            'providers' => (object) EmailSetting::getProviderPresets(),
            'defaultFromName' => (string) config('app.name'),
        ]);
    }

    /**
     * Store new email configuration
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'provider' => 'required|string',
            'mail_host' => 'required|string|max:255',
            'mail_port' => 'required|integer',
            'mail_username' => 'required|string|max:255',
            'mail_password' => 'required|string',
            'mail_encryption' => 'required|in:tls,ssl,none',
            'mail_from_address' => 'required|email',
            'mail_from_name' => 'required|string|max:255',
        ]);

        $validated['mail_mailer'] = 'smtp';
        $validated['is_active'] = false;

        $setting = EmailSetting::create($validated);

        return redirect()
            ->route('admin.settings.email.index')
            ->with('success', 'تم إضافة إعدادات البريد الإلكتروني بنجاح');
    }

    /**
     * Show edit form
     */
    public function edit(EmailSetting $emailSetting): Response
    {
        return Inertia::render('Settings/Email/Form', [
            'providers' => (object) EmailSetting::getProviderPresets(),
            'emailSetting' => [
                ...$emailSetting->only('id', 'provider', 'mail_host', 'mail_port', 'mail_username', 'mail_encryption', 'mail_from_address', 'mail_from_name'),
                'is_active' => (bool) $emailSetting->is_active,
            ],
        ]);
    }

    /**
     * Update email configuration
     */
    public function update(Request $request, EmailSetting $emailSetting)
    {
        $validated = $request->validate([
            'provider' => 'required|string',
            'mail_host' => 'required|string|max:255',
            'mail_port' => 'required|integer',
            'mail_username' => 'required|string|max:255',
            'mail_password' => 'nullable|string',
            'mail_encryption' => 'required|in:tls,ssl,none',
            'mail_from_address' => 'required|email',
            'mail_from_name' => 'required|string|max:255',
        ]);

        // Only update password if provided
        if (empty($validated['mail_password'])) {
            unset($validated['mail_password']);
        }

        $emailSetting->update($validated);

        return redirect()
            ->route('admin.settings.email.index')
            ->with('success', 'تم تحديث إعدادات البريد الإلكتروني بنجاح');
    }

    /**
     * Delete email configuration
     */
    public function destroy(EmailSetting $emailSetting)
    {
        if ($emailSetting->is_active) {
            return back()->with('error', 'لا يمكن حذف الإعدادات النشطة');
        }

        $emailSetting->delete();

        return redirect()
            ->route('admin.settings.email.index')
            ->with('success', 'تم حذف إعدادات البريد الإلكتروني بنجاح');
    }

    /**
     * Activate email configuration
     */
    public function activate(EmailSetting $emailSetting)
    {
        $emailSetting->activate();

        return back()->with('success', 'تم تفعيل إعدادات البريد الإلكتروني بنجاح');
    }

    /**
     * Test email configuration
     */
    public function test(Request $request, EmailSetting $emailSetting)
    {
        $request->validate([
            'test_email' => 'required|email',
        ]);

        try {
            // Apply settings temporarily
            $emailSetting->applyToConfig();
            
            // Set timeout
            config(['mail.mailers.smtp.timeout' => 30]);
            
            // Clear mail cache
            app('mail.manager')->forgetMailers();

            // Send test email - Mail::raw() will throw exception on failure
            Mail::raw('هذا بريد اختبار من نظام إدارة التعلم. إذا استلمت هذه الرسالة، فإن إعدادات SMTP تعمل بشكل صحيح.', function ($message) use ($request) {
                $message->to($request->test_email)
                    ->subject('اختبار إعدادات البريد الإلكتروني - LMS');
            });

            // Save test results
            $emailSetting->update([
                'test_results' => [
                    'status' => 'success',
                    'message' => 'تم إرسال البريد الاختباري بنجاح',
                    'tested_email' => $request->test_email,
                    'tested_at' => now()->toDateTimeString(),
                ],
                'last_tested_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'تم إرسال البريد الاختباري بنجاح إلى ' . $request->test_email,
            ]);
        } catch (Swift_TransportException $e) {
            Log::error('Email test failed - Transport Exception', [
                'error' => $e->getMessage(),
                'setting_id' => $emailSetting->id,
                'trace' => $e->getTraceAsString(),
            ]);

            // Save test results
            $emailSetting->update([
                'test_results' => [
                    'status' => 'failed',
                    'message' => $e->getMessage(),
                    'tested_email' => $request->test_email,
                    'tested_at' => now()->toDateTimeString(),
                ],
                'last_tested_at' => now(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'فشل إرسال البريد الاختباري: ' . $e->getMessage(),
            ], 500);
        } catch (\Exception $e) {
            Log::error('Email test failed', [
                'error' => $e->getMessage(),
                'setting_id' => $emailSetting->id,
                'trace' => $e->getTraceAsString(),
            ]);

            // Save test results
            $emailSetting->update([
                'test_results' => [
                    'status' => 'failed',
                    'message' => $e->getMessage(),
                    'tested_email' => $request->test_email,
                    'tested_at' => now()->toDateTimeString(),
                ],
                'last_tested_at' => now(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'فشل إرسال البريد الاختباري: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get provider preset via AJAX
     */
    public function getProviderPreset($provider)
    {
        $presets = EmailSetting::getProviderPresets();

        if (isset($presets[$provider])) {
            return response()->json($presets[$provider]);
        }

        return response()->json(['error' => 'Provider not found'], 404);
    }

    /**
     * Test email configuration before saving (temporary test)
     */
    public function testTemp(Request $request)
    {
        $validated = $request->validate([
            'mail_host' => 'required|string|max:255',
            'mail_port' => 'required|integer',
            'mail_username' => 'required|string|max:255',
            'mail_password' => 'required|string',
            'mail_encryption' => 'required|in:tls,ssl,none',
            'mail_from_address' => 'required|email',
            'mail_from_name' => 'required|string|max:255',
            'test_email' => 'required|email',
        ]);

        try {
            // Temporarily set mail configuration
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.transport' => 'smtp',
                'mail.mailers.smtp.host' => $validated['mail_host'],
                'mail.mailers.smtp.port' => $validated['mail_port'],
                'mail.mailers.smtp.username' => $validated['mail_username'],
                'mail.mailers.smtp.password' => $validated['mail_password'],
                'mail.mailers.smtp.encryption' => $validated['mail_encryption'] !== 'none' ? $validated['mail_encryption'] : null,
                'mail.mailers.smtp.timeout' => 30,
                'mail.from.address' => $validated['mail_from_address'],
                'mail.from.name' => $validated['mail_from_name'],
            ]);

            // Clear mail cache
            app('mail.manager')->forgetMailers();

            // Send test email - Mail::raw() will throw exception on failure
            Mail::raw('هذا بريد اختبار من نظام إدارة التعلم. إذا استلمت هذه الرسالة، فإن إعدادات SMTP تعمل بشكل صحيح.', function ($message) use ($validated) {
                $message->to($validated['test_email'])
                    ->subject('اختبار إعدادات البريد الإلكتروني - LMS');
            });

            return response()->json([
                'success' => true,
                'message' => 'تم إرسال البريد الاختباري بنجاح إلى ' . $validated['test_email'],
            ]);
        } catch (Swift_TransportException $e) {
            Log::error('Email test failed (temp) - Transport Exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'فشل إرسال البريد الاختباري: ' . $e->getMessage(),
            ], 500);
        } catch (\Exception $e) {
            Log::error('Email test failed (temp)', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'فشل إرسال البريد الاختباري: ' . $e->getMessage(),
            ], 500);
        }
    }
}
