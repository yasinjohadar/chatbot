<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SiteSettingsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SiteSettingController extends Controller
{
    public function __construct(
        protected SiteSettingsService $siteSettings
    ) {}

    /**
     * Display site settings form.
     */
    public function index(): Response
    {
        $this->siteSettings->initializeDefaults();
        $settings = $this->siteSettings->getSettings();
        $sections = config('site-settings.sections', []);
        $defaultSection = config('site-settings.default', 'contact');
        $activeSection = session('active_section', $defaultSection);

        if (! array_key_exists($activeSection, $sections)) {
            $activeSection = $defaultSection;
        }

        $fields = collect($sections)->flatMap(fn ($section) => $section['keys'] ?? [])->unique()->values();

        return Inertia::render('Settings/Site', [
            'settings' => (object) $fields->mapWithKeys(fn ($key) => [$key => (string) ($settings[$key] ?? '')])->all(),
            'sections' => collect($sections)->map(fn ($section, $id) => [
                'id' => $id,
                'label' => $section['label'],
                'icon' => $section['icon'],
                'description' => $section['description'] ?? null,
                'keys' => $section['keys'] ?? [],
            ])->values(),
            'activeSection' => $activeSection,
        ]);
    }

    /**
     * Update site settings.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'site_email' => ['nullable', 'string', 'email', 'max:255'],
            'site_phone' => ['nullable', 'string', 'max:50'],
            'site_whatsapp' => ['nullable', 'string', 'max:50'],
            'site_address' => ['nullable', 'string', 'max:500'],
            'site_working_hours' => ['nullable', 'string', 'max:255'],
            'facebook_url' => ['nullable', 'string', 'max:500'],
            'youtube_url' => ['nullable', 'string', 'max:500'],
            'instagram_url' => ['nullable', 'string', 'max:500'],
            'linkedin_url' => ['nullable', 'string', 'max:500'],
            'github_url' => ['nullable', 'string', 'max:500'],
            'telegram_url' => ['nullable', 'string', 'max:500'],
        ], [], [
            'site_email' => 'البريد الإلكتروني',
            'site_phone' => 'رقم الهاتف',
            'site_whatsapp' => 'رقم الواتساب',
            'site_address' => 'العنوان',
            'site_working_hours' => 'ساعات العمل',
            'facebook_url' => 'رابط فيسبوك',
            'youtube_url' => 'رابط يوتيوب',
            'instagram_url' => 'رابط انستغرام',
            'linkedin_url' => 'رابط لينكد إن',
            'github_url' => 'رابط جيت هاب',
            'telegram_url' => 'رابط تليجرام',
        ]);

        $this->siteSettings->updateSettings($validated);

        $activeSection = $request->input('_active_section', config('site-settings.default', 'contact'));
        $sections = config('site-settings.sections', []);
        if (! array_key_exists($activeSection, $sections)) {
            $activeSection = config('site-settings.default', 'contact');
        }

        return redirect()
            ->route('admin.settings.site.index')
            ->with('success', 'تم حفظ إعدادات الموقع بنجاح')
            ->with('active_section', $activeSection);
    }
}
