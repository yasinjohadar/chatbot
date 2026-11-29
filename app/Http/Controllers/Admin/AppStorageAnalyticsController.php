<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppStorageConfig;
use App\Services\Storage\AppStorageAnalyticsService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AppStorageAnalyticsController extends Controller
{
    public function __construct(
        private AppStorageAnalyticsService $analyticsService
    ) {}

    /**
     * عرض صفحة التحليلات
     */
    public function index(Request $request)
    {
        $configs = AppStorageConfig::where('is_active', true)->get();
        $selectedConfig = null;
        $stats = null;
        $period = $request->get('period', 'month');
        $fileType = $request->get('file_type');

        if ($request->filled('config_id')) {
            $selectedConfig = AppStorageConfig::findOrFail($request->config_id);
            
            $startDate = match($period) {
                'day' => now()->startOfDay(),
                'week' => now()->startOfWeek(),
                'month' => now()->startOfMonth(),
                'year' => now()->startOfYear(),
                default => now()->startOfMonth(),
            };
            
            $endDate = now();
            $stats = $this->analyticsService->getStats($selectedConfig, $startDate, $endDate, $fileType);
            
            $budgetAlert = $this->analyticsService->checkBudgetAlert($selectedConfig);
        }

        $budgetAlert = $budgetAlert ?? null;
        $gb = fn ($bytes) => number_format(((float) $bytes) / (1024 ** 3), 2).' GB';

        return Inertia::render('Storage/Configs/Analytics', [
            'configs' => $configs->map(fn (AppStorageConfig $config) => [
                'id' => $config->id,
                'label' => $config->name.' ('.(AppStorageConfig::DRIVERS[$config->driver] ?? $config->driver).')',
            ])->values(),
            'filters' => [
                'config_id' => (string) $request->get('config_id', ''),
                'period' => $period,
                'file_type' => (string) ($fileType ?? ''),
            ],
            'stats' => $stats ? [
                'stored' => $gb($stats['total_bytes_stored']),
                'uploaded' => $gb($stats['total_bytes_uploaded']),
                'downloaded' => $gb($stats['total_bytes_downloaded']),
                'cost' => '$'.number_format((float) $stats['total_cost'], 2),
            ] : null,
            'budgetAlert' => $budgetAlert ? ['message' => $budgetAlert['message'] ?? ''] : null,
        ]);
    }
}
