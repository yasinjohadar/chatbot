@extends('admin.layouts.master')

@section('page-title', 'مستندات المعرفة')

@section('content')
<div class="main-content app-content">
    <div class="container-fluid">

        @include('admin.partials.ui.alerts')

        @include('admin.partials.ui.page-header', [
            'breadcrumbs' => [
                ['label' => 'لوحة التحكم', 'url' => route('admin.dashboard')],
                ['label' => 'مجيب آلي'],
                ['label' => 'المستندات'],
            ],
            'title' => 'مستندات المعرفة',
            'subtitle' => 'ملفات نصية (txt/md) أو PDF يُستخرج نصها ويُضاف إلى معرفة المجيب الآلي',
            'actions' => '<a href="' . route('admin.bot-knowledge.documents.create') . '" class="btn btn-primary btn-wave"><i class="ri-upload-line me-1"></i> رفع مستند</a>',
        ])

        <div class="card custom-card data-table-card">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="fw-bold fs-16">القائمة</span>
                <span class="table-count-badge">{{ $documents->total() }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table data-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>العنوان</th>
                                <th>الصيغة</th>
                                <th>الحالة</th>
                                <th>ملاحظات</th>
                                <th style="width: 160px;">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($documents as $document)
                            <tr>
                                <td class="text-muted fw-medium">{{ $document->id }}</td>
                                <td class="fw-medium">{{ $document->title }}</td>
                                <td><code>{{ strtoupper(pathinfo($document->file_path, PATHINFO_EXTENSION)) }}</code></td>
                                <td>
                                    @php
                                        $statusMap = [
                                            'processed' => ['نجحت المعالجة', 'success'],
                                            'pending' => ['قيد المعالجة', 'warning'],
                                            'failed' => ['فشلت المعالجة', 'danger'],
                                        ];
                                        [$label, $variant] = $statusMap[$document->status] ?? [$document->status, 'secondary'];
                                    @endphp
                                    <span class="badge-soft badge-soft-{{ $variant }}">{{ $label }}</span>
                                </td>
                                <td class="text-muted small">{{ Str::limit($document->error ?? ($document->extracted_text ? mb_strlen($document->extracted_text) . ' حرف مستخرج' : ''), 60) }}</td>
                                <td>
                                    <div class="action-btn-group">
                                        <form action="{{ route('admin.bot-knowledge.documents.reprocess', $document) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="action-btn" title="إعادة المعالجة"><i class="ri-refresh-line"></i></button>
                                        </form>
                                        <form action="{{ route('admin.bot-knowledge.documents.destroy', $document) }}" method="POST" class="d-inline" onsubmit="return confirm('حذف هذا المستند؟')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="action-btn action-btn--delete" title="حذف"><i class="ri-delete-bin-line"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <div class="empty-state-icon"><i class="ri-file-text-line"></i></div>
                                        <h5 class="fw-bold mb-2">لا توجد مستندات بعد</h5>
                                        <p class="text-muted mb-3">ارفع ملف txt أو md (الأفضل) أو PDF ليتم استخراج نصه.</p>
                                        <a href="{{ route('admin.bot-knowledge.documents.create') }}" class="btn btn-primary btn-sm">
                                            <i class="ri-upload-line me-1"></i> رفع مستند
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($documents->hasPages())
                <div class="card-footer">{{ $documents->links() }}</div>
            @endif
        </div>

    </div>
</div>
@endsection
