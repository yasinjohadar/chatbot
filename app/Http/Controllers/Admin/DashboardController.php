<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $onlineThreshold = now()->subMinutes(5)->timestamp;

        $onlineCount = DB::table('sessions')
            ->where('last_activity', '>=', $onlineThreshold)
            ->whereNotNull('user_id')
            ->distinct()
            ->count('user_id');

        $user = auth()->user();
        $roleLabel = $user->roles->first()?->name ?? 'مدير';

        return Inertia::render('Dashboard', [
            'roleLabel' => $roleLabel,
            'stats' => [
                'users_total' => User::count(),
                'users_online' => $onlineCount,
            ],
            'shortcuts' => $this->resolveShortcuts(),
        ]);
    }

    private function resolveShortcuts(): array
    {
        $shortcuts = [];

        foreach (config('admin-dashboard.shortcuts', []) as $item) {
            if (! empty($item['permission']) && ! auth()->user()->can($item['permission'])) {
                continue;
            }

            if (empty($item['route']) || ! Route::has($item['route'])) {
                continue;
            }

            $shortcuts[] = $item;
        }

        return $shortcuts;
    }
}
