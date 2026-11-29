<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\MediaVariant;
use App\Models\MediaUsage;
use App\Models\MediaConversion;
use App\Models\StorageSyncDeadLetter;
use App\Services\Media\MediaManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class MediaController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:media-list')->only(['index', 'conversions', 'orphans']);
        $this->middleware('permission:media-show')->only('show');
        $this->middleware('permission:media-delete')->only(['destroy', 'softDelete', 'deleteOrphans', 'deleteConversion', 'deleteDeadLetter']);
        $this->middleware('permission:media-sync')->only(['syncNow', 'restore', 'retryDeadLetter', 'resolveAllDeadLetters', 'retryConversion']);
        $this->middleware('permission:media-dead-letters')->only('deadLetters');
    }

    // ==================== Media List ====================
    public function index(Request $request)
    {
        $query = Media::with(['uploader', 'variants'])
            ->whereNull('deleted_at');

        // Filters
        if ($request->filled('provider')) {
            $query->where('provider', $request->provider);
        }
        if ($request->filled('sync_status')) {
            $query->where('sync_status', $request->sync_status);
        }
        if ($request->filled('visibility')) {
            $query->where('visibility', $request->visibility);
        }
        if ($request->filled('mime_type')) {
            $query->where('mime_type', 'like', $request->mime_type . '%');
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('path', 'like', "%{$search}%")
                  ->orWhere('checksum', 'like', "%{$search}%");
            });
        }

        $filteredCount = (clone $query)->count();

        $media = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString()
            ->through(fn (Media $file) => [
                'id' => $file->id,
                'path' => $file->path,
                'provider' => $file->provider,
                'mime_type' => $file->mime_type,
                'extension' => $file->extension,
                'size_formatted' => $file->sizeFormatted(),
                'visibility' => $file->visibility,
                'is_synced' => (bool) $file->is_synced,
                'reference_count' => $file->reference_count,
                'created_at' => $file->created_at?->diffForHumans(),
                'created_at_full' => $file->created_at?->locale('ar')->translatedFormat('j F Y، H:i'),
            ]);

        $stats = [
            'total' => Media::whereNull('deleted_at')->count(),
            'synced' => Media::whereNull('deleted_at')->where('is_synced', true)->count(),
            'pending' => Media::whereNull('deleted_at')->where('is_synced', false)->count(),
            'orphaned' => Media::whereNull('deleted_at')->where('reference_count', 0)->count(),
            'total_size' => self::formatBytes((int) Media::whereNull('deleted_at')->sum('size')),
            'filtered' => $filteredCount,
        ];

        return Inertia::render('Media/Index', [
            'media' => $media,
            'stats' => $stats,
            'filters' => [
                'search' => (string) $request->input('search', ''),
                'provider' => (string) $request->input('provider', ''),
                'sync_status' => (string) $request->input('sync_status', ''),
                'visibility' => (string) $request->input('visibility', ''),
            ],
        ]);
    }

    // ==================== Media Detail ====================
    public function show(Media $medium)
    {
        $medium->load(['uploader', 'variants']);

        return Inertia::render('Media/Show', [
            'medium' => [
                'id' => $medium->id,
                'uuid' => $medium->uuid,
                'path' => $medium->path,
                'provider' => $medium->provider,
                'mime_type' => $medium->mime_type,
                'extension' => $medium->extension,
                'size_formatted' => $medium->sizeFormatted(),
                'visibility' => $medium->visibility,
                'checksum' => $medium->checksum,
                'reference_count' => $medium->reference_count,
                'is_synced' => (bool) $medium->is_synced,
                'sync_status' => $medium->sync_status,
                'uploader' => $medium->uploader?->name,
                'created_at' => $medium->created_at?->diffForHumans(),
            ],
            'variants' => $medium->variants->map(fn (MediaVariant $variant) => [
                'id' => $variant->id,
                'name' => $variant->name,
                'path' => $variant->path,
                'size_formatted' => $variant->sizeFormatted(),
                'is_generated' => (bool) $variant->is_generated,
            ])->values(),
            'usages' => $medium->usages()->get()->map(fn (MediaUsage $usage) => [
                'id' => $usage->id,
                'collection' => $usage->collection,
                'field' => $usage->field,
                'model' => class_basename((string) $usage->model_type).' #'.$usage->model_id,
                'created_at' => $usage->created_at?->diffForHumans(),
            ])->values(),
            'conversions' => $medium->conversions()->orderBy('created_at', 'desc')->get()
                ->map(fn (MediaConversion $conv) => $this->presentConversion($conv))->values(),
        ]);
    }

    // ==================== Delete Media ====================
    public function destroy(Media $medium)
    {
        app(MediaManager::class)->forceDelete($medium);
        return redirect()->route('admin.media.index')->with('success', 'تم حذف الملف نهائياً');
    }

    public function softDelete(Media $medium)
    {
        $medium->softDelete();
        return redirect()->back()->with('success', 'تم حذف الملف مؤقتاً');
    }

    public function restore(Media $medium)
    {
        $medium->restore();
        return redirect()->back()->with('success', 'تم استعادة الملف');
    }

    public function syncNow(Media $medium)
    {
        dispatch(new \App\Jobs\StorageSyncJob($medium->path, $medium->disk));
        return redirect()->back()->with('success', 'تم جدولة المزامنة');
    }

    // ==================== Dead Letters ====================
    public function deadLetters(Request $request)
    {
        $query = StorageSyncDeadLetter::with('batch');

        if ($request->filled('resolved')) {
            $query->where('resolved', $request->resolved === '1');
        }
        if ($request->filled('target_disk')) {
            $query->where('target_disk', $request->target_disk);
        }

        $deadLetters = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString()
            ->through(fn (StorageSyncDeadLetter $dl) => [
                'id' => $dl->id,
                'file_path' => $dl->file_path,
                'target_disk' => $dl->target_disk,
                'error' => $dl->error,
                'attempts' => $dl->attempts,
                'resolved' => (bool) $dl->resolved,
                'created_at' => $dl->created_at?->diffForHumans(),
            ]);

        $stats = [
            'total' => StorageSyncDeadLetter::count(),
            'unresolved' => StorageSyncDeadLetter::where('resolved', false)->count(),
            'resolved' => StorageSyncDeadLetter::where('resolved', true)->count(),
        ];

        return Inertia::render('Media/DeadLetters', compact('deadLetters', 'stats'));
    }

    public function retryDeadLetter(StorageSyncDeadLetter $deadLetter)
    {
        dispatch(new \App\Jobs\StorageSyncJob(
            $deadLetter->file_path,
            $deadLetter->target_disk,
            $deadLetter->batch_id
        ));
        $deadLetter->markResolved();
        return redirect()->back()->with('success', 'تم إعادة محاولة المزامنة');
    }

    public function deleteDeadLetter(StorageSyncDeadLetter $deadLetter)
    {
        $deadLetter->delete();
        return redirect()->back()->with('success', 'تم حذف السجل');
    }

    public function resolveAllDeadLetters()
    {
        StorageSyncDeadLetter::where('resolved', false)->update(['resolved' => true, 'resolved_at' => now()]);
        return redirect()->back()->with('success', 'تم تحديد الكل كمحلول');
    }

    // ==================== Conversions ====================
    public function conversions(Request $request)
    {
        $query = MediaConversion::with('media');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $conversions = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString()
            ->through(fn (MediaConversion $conv) => $this->presentConversion($conv));

        $stats = [
            'total' => MediaConversion::count(),
            'pending' => MediaConversion::where('status', 'pending')->count(),
            'processing' => MediaConversion::where('status', 'processing')->count(),
            'completed' => MediaConversion::where('status', 'completed')->count(),
            'failed' => MediaConversion::where('status', 'failed')->count(),
        ];

        return Inertia::render('Media/Conversions', compact('conversions', 'stats'));
    }

    public function retryConversion(MediaConversion $conversion)
    {
        if ($conversion->canRetry()) {
            $conversion->update(['status' => 'pending', 'error' => null]);
            $media = $conversion->media;
            if (str_starts_with($conversion->type, 'variant_')) {
                $variantName = str_replace('variant_', '', $conversion->type);
                dispatch(new \App\Jobs\Media\GenerateThumbnailJob($media, $variantName));
            } elseif ($conversion->type === 'optimize') {
                dispatch(new \App\Jobs\Media\OptimizeImageJob($media));
            } elseif ($conversion->type === 'transcode') {
                dispatch(new \App\Jobs\Media\VideoTranscodeJob($media));
            } elseif ($conversion->type === 'virus_scan') {
                dispatch(new \App\Jobs\Media\VirusScanJob($media));
            }
        }
        return redirect()->back()->with('success', 'تم إعادة محاولة التحويل');
    }

    public function deleteConversion(MediaConversion $conversion)
    {
        $conversion->delete();
        return redirect()->back()->with('success', 'تم حذف السجل');
    }

    // ==================== Orphaned Files ====================
    public function orphans(Request $request)
    {
        $query = Media::orphaned()
            ->whereNull('deleted_at')
            ->with('uploader');

        if ($request->filled('provider')) {
            $query->where('provider', $request->provider);
        }

        $orphans = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString()
            ->through(fn (Media $file) => [
                'id' => $file->id,
                'path' => $file->path,
                'provider' => $file->provider,
                'extension' => $file->extension,
                'size_formatted' => $file->sizeFormatted(),
                'uploader' => $file->uploader?->name,
                'created_at' => $file->created_at?->diffForHumans(),
            ]);

        $stats = [
            'total' => Media::orphaned()->whereNull('deleted_at')->count(),
            'total_size' => self::formatBytes((int) Media::orphaned()->whereNull('deleted_at')->sum('size')),
            'by_provider' => Media::orphaned()->whereNull('deleted_at')
                ->select('provider', DB::raw('count(*) as count'))
                ->groupBy('provider')
                ->get()
                ->mapWithKeys(fn($r) => [$r->provider => $r->count])
                ->toArray(),
        ];

        return Inertia::render('Media/Orphans', compact('orphans', 'stats'));
    }

    public function deleteOrphans(Request $request)
    {
        $ids = $request->input('ids', []);
        $query = Media::orphaned()->whereNull('deleted_at');
        
        if (!empty($ids)) {
            $query->whereIn('id', $ids);
        }

        $count = $query->count();
        $query->each(fn($media) => app(MediaManager::class)->forceDelete($media));

        return redirect()->back()->with('success', "تم حذف {$count} ملف يتيم");
    }

    private function presentConversion(MediaConversion $conv): array
    {
        return [
            'id' => $conv->id,
            'media_id' => $conv->media_id,
            'type' => $conv->type,
            'status' => $conv->status,
            'attempts' => $conv->attempts,
            'error' => $conv->error,
            'created_at' => $conv->created_at?->diffForHumans(),
            'can_retry' => $conv->canRetry(),
        ];
    }

    /** Same output as the old Blade formatBytesHelper(). */
    private static function formatBytes(int $bytes): string
    {
        if ($bytes === 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 1).' '.$units[$i];
    }
}
