<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Props shared with every Inertia page.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $user->username,
                    'photo_url' => $user->photo ? asset('storage/'.$user->photo) : null,
                ] : null,
                // Lazy: only resolved when the page is actually rendered.
                'permissions' => fn () => $user
                    ? $user->getAllPermissions()->pluck('name')->values()
                    : [],
            ],
            // Header bell: WhatsApp conversations waiting for a staff member.
            'awaitingHuman' => fn () => $user ? \App\Models\WhatsAppChat::awaitingHuman()->count() : 0,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'info' => fn () => $request->session()->get('info'),
                'warning' => fn () => $request->session()->get('warning'),
                'status' => fn () => $request->session()->get('status'),
            ],
        ];
    }
}
