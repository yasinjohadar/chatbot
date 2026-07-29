<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $onlineThreshold = now()->subMinutes(5)->timestamp;

        $onlineCount = DB::table('sessions')
            ->where('last_activity', '>=', $onlineThreshold)
            ->whereNotNull('user_id')
            ->distinct()
            ->count('user_id');

        $user = auth()->user();
        $roleLabel = $user->roles->first()?->name ?? 'مدير';

        return view('admin.dashboard', [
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

            if (! empty($item['route']) && ! \Route::has($item['route'])) {
                continue;
            }

            $shortcuts[] = array_merge($item, [
                'url' => route($item['route']),
                'badge' => null,
            ]);
        }

        return $shortcuts;
    }
}
