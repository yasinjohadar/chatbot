@extends('admin.layouts.master')

@section('page-title', 'مصادر المعرفة (RAG)')

@section('content')
<div class="main-content app-content">
    <div class="container-fluid">
        @include('admin.partials.ui.alerts')
        @include('admin.partials.ui.page-header', [
            'breadcrumbs' => [
                ['label' => 'لوحة التحكم', 'url' => route('admin.dashboard')],
                ['label' => 'مجيب آلي'],
                ['label' => 'مصادر المعرفة'],
            ],
            'title' => 'مصادر المعرفة (RAG)',
            'subtitle' => 'رفع ملفات، روابط صفحات، أو زحف مواقع توثيق — ثم استرجاع ذكي عند الرد',
            'actions' => '<a href="' . route('admin.bot-knowledge.sources.create') . '" class="btn btn-primary btn-wave"><i class="ri-add-line me-1"></i> مصدر جديد</a>
                <a href="' . route('admin.bot-knowledge.sources.preview-form') . '" class="btn btn-outline-secondary btn-wave"><i class="ri-search-eye-line me-1"></i> معاينة</a>',
        ])

        <div class="card custom-card data-table-card">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="fw-bold fs-16">القائمة</span>
                <span class="table-count-badge">{{ $sources->total() }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table data-table mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>الاسم</th>
                                <th>النوع</th>
                                <th>الحالة</th>
                                <th>صفحات / قطع</th>
                                <th>آخر مزامنة</th>
                                <th style="width: 200px;">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($sources as $source)
                            <tr>
                                <td class="text-muted">{{ $source->id }}</td>
                                <td>
                                    <div class="fw-medium">{{ $source->name }}</div>
                                    @if($source->source_uri)
                                        <div class="small text-muted text-truncate" style="max-width:280px">{{ $source->source_uri }}</div>
                                    @endif
                                    @if($source->domain)
                                        <span class="badge-soft badge-soft-info">{{ $source->domain->name }}</span>
                                    @endif
                                </td>
                                <td>{{ $source->typeLabel() }}</td>
                                <td>
                                    @php
                                        $map = [
                                            'ready' => ['جاهز', 'success'],
                                            'syncing' => ['مزامنة...', 'warning'],
                                            'pending' => ['بالانتظار', 'warning'],
                                            'failed' => ['فشل', 'danger'],
                                            'idle' => ['خامل', 'secondary'],
                                        ];
                                        [$label, $variant] = $map[$source->sync_status] ?? [$source->sync_status, 'secondary'];
                                    @endphp
                                    <span class="badge-soft badge-soft-{{ $variant }}">{{ $label }}</span>
                                    @unless($source->is_active)
                                        <span class="badge-soft badge-soft-secondary">معطّل</span>
                                    @endunless
                                    @if($source->last_error)
                                        <div class="small text-danger mt-1">{{ Str::limit($source->last_error, 80) }}</div>
                                    @endif
                                </td>
                                <td>{{ $source->pages_count }} / {{ $source->chunks_count }}</td>
                                <td class="small text-muted">{{ optional($source->last_synced_at)->diffForHumans() ?? '—' }}</td>
                                <td>
                                    <div class="action-btn-group">
                                        <a href="{{ route('admin.bot-knowledge.sources.show', $source) }}" class="action-btn" title="عرض"><i class="ri-eye-line"></i></a>
                                        <a href="{{ route('admin.bot-knowledge.sources.edit', $source) }}" class="action-btn" title="تعديل"><i class="ri-edit-line"></i></a>
                                        <form action="{{ route('admin.bot-knowledge.sources.sync', $source) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="action-btn" title="مزامنة"><i class="ri-refresh-line"></i></button>
                                        </form>
                                        <form action="{{ route('admin.bot-knowledge.sources.destroy', $source) }}" method="POST" class="d-inline" onsubmit="return confirm('حذف المصدر وكل قطعه؟')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="action-btn action-btn--delete" title="حذف"><i class="ri-delete-bin-line"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <h5 class="fw-bold mb-2">لا توجد مصادر بعد</h5>
                                        <p class="text-muted mb-3">أضف رابط توثيق أو ارفع ملفاً لبناء قاعدة معرفة ذكية.</p>
                                        <a href="{{ route('admin.bot-knowledge.sources.create') }}" class="btn btn-primary btn-sm">مصدر جديد</a>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($sources->hasPages())
            <div class="card-footer">{{ $sources->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
