<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Storage\StorageMigrationService;
use App\Services\Storage\CloudFirstStorageRouter;
use Illuminate\Http\Request;
use Inertia\Inertia;

class StorageMigrationController extends Controller
{
    protected StorageMigrationService $migrationService;
    protected CloudFirstStorageRouter $router;

    public function __construct(StorageMigrationService $migrationService, CloudFirstStorageRouter $router)
    {
        $this->middleware('permission:storage-migration-view')->only(['index', 'analyze', 'batchStatus', 'batches', 'verify']);
        $this->middleware('permission:storage-migration-run')->only(['startMigration', 'startAllMigration', 'cancelBatch', 'cleanup']);
        $this->migrationService = $migrationService;
        $this->router = $router;
    }

    public function index()
    {
        $analysis = $this->migrationService->analyzeLocalFiles();
        $batches = $this->migrationService->getBatches(10);

        return Inertia::render('Storage/Migration/Index', [
            'analysis' => $this->presentAnalysis($analysis),
            'batches' => collect($batches['items'] ?? [])->map(fn ($batch) => [
                'id' => $batch->id,
                'name' => $batch->name,
                'disk_name' => $batch->disk_name,
                'status' => $batch->status,
                'progress_percentage' => $batch->progress_percentage,
                'successful_files' => $batch->successful_files,
                'failed_files' => $batch->failed_files,
                'total_files' => $batch->total_files,
                'started_at' => $batch->started_at?->diffForHumans(),
            ])->values(),
            'fallbackDisk' => config('storage.fallback_disk', 'public'),
        ]);
    }

    /** Analysis without the per-file listing (can be huge). */
    private function presentAnalysis(array $analysis): array
    {
        return [
            'disks' => collect($analysis['disks'] ?? [])->map(fn (array $disk) => [
                'path_prefix' => $disk['path_prefix'] ?? implode(', ', $disk['prefixes'] ?? []),
                'total_files' => $disk['total_files'] ?? 0,
                'total_size_formatted' => $disk['total_size_formatted'] ?? '',
            ])->all(),
            'total_files' => $analysis['total_files'] ?? 0,
            'total_size_formatted' => $analysis['total_size_formatted'] ?? '0 B',
        ];
    }

    public function analyze(?string $disk = null)
    {
        $analysis = $this->migrationService->analyzeLocalFiles($disk);
        return response()->json($analysis);
    }

    public function startMigration(Request $request)
    {
        $validated = $request->validate([
            'disk_name' => 'required|string',
            'batch_size' => 'nullable|integer|min:10|max:500',
            'async' => 'nullable|boolean',
            'delete_local' => 'nullable|boolean',
        ]);

        try {
            $batch = $this->migrationService->startMigration(
                $validated['disk_name'],
                $validated['batch_size'] ?? 50,
                $validated['async'] ?? true,
                (bool) ($validated['delete_local'] ?? false)
            );

            return response()->json([
                'success' => true,
                'batch_id' => $batch->id,
                'total_files' => $batch->total_files,
                'message' => "تم بدء ترحيل {$batch->total_files} ملف",
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function startAllMigration(Request $request)
    {
        $validated = $request->validate([
            'batch_size' => 'nullable|integer|min:10|max:500',
            'async' => 'nullable|boolean',
            'delete_local' => 'nullable|boolean',
        ]);

        $results = $this->migrationService->migrateAll(
            $validated['batch_size'] ?? 50,
            $validated['async'] ?? true,
            (bool) ($validated['delete_local'] ?? false)
        );

        return response()->json([
            'success' => true,
            'results' => $results,
            'message' => 'تم بدء ترحيل جميع الملفات',
        ]);
    }

    public function batchStatus(int $batchId)
    {
        $status = $this->migrationService->getBatchStatus($batchId);
        
        if (!$status) {
            return response()->json(['success' => false, 'message' => 'الدفعة غير موجودة'], 404);
        }

        return response()->json(['success' => true, 'data' => $status]);
    }

    public function cancelBatch(int $batchId)
    {
        $result = $this->migrationService->cancelBatch($batchId);
        
        return response()->json([
            'success' => $result,
            'message' => $result ? 'تم إلغاء الدفعة' : 'فشل الإلغاء',
        ]);
    }

    public function verify(string $diskName)
    {
        $verification = $this->migrationService->verifyMigration($diskName);
        return response()->json($verification);
    }

    public function cleanup(string $diskName)
    {
        $result = $this->migrationService->cleanupLocalAfterMigration($diskName);
        return response()->json($result);
    }

    public function batches()
    {
        $batches = $this->migrationService->getBatches(20);
        return response()->json($batches);
    }
}
