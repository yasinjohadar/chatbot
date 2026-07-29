@extends('admin.layouts.master')

@section('page-title', 'حقائق تسويقية')

@section('content')
<div class="main-content app-content">
    <div class="container-fluid">

        @include('admin.partials.ui.alerts')

        @include('admin.partials.ui.page-header', [
            'breadcrumbs' => [
                ['label' => 'لوحة التحكم', 'url' => route('admin.dashboard')],
                ['label' => 'مجيب آلي'],
                ['label' => 'حقائق تسويقية'],
            ],
            'title' => 'الحقائق التسويقية',
            'subtitle' => 'نصوص دقيقة يجب على المجيب الآلي استخدامها حرفياً بدون اختلاق معلومات',
            'actions' => '<a href="' . route('admin.bot-knowledge.marketing-facts.create') . '" class="btn btn-primary btn-wave"><i class="ri-add-line me-1"></i> حقيقة جديدة</a>',
        ])

        <div class="card custom-card data-table-card">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="fw-bold fs-16">القائمة</span>
                <span class="table-count-badge">{{ $facts->total() }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table data-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>العنوان</th>
                                <th>النص</th>
                                <th>الأولوية</th>
                                <th>الفترة</th>
                                <th>الحالة</th>
                                <th style="width: 140px;">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($facts as $fact)
                            <tr>
                                <td class="text-muted fw-medium">{{ $fact->id }}</td>
                                <td class="fw-medium">{{ $fact->title }}</td>
                                <td class="text-muted">{{ Str::limit($fact->exact_text, 70) }}</td>
                                <td>{{ $fact->priority }}</td>
                                <td class="text-muted small">
                                    @if($fact->starts_at || $fact->ends_at)
                                        {{ $fact->starts_at?->format('Y-m-d') ?? '—' }} → {{ $fact->ends_at?->format('Y-m-d') ?? '—' }}
                                    @else
                                        دائم
                                    @endif
                                </td>
                                <td>
                                    <form action="{{ route('admin.bot-knowledge.marketing-facts.toggle-active', $fact) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm {{ $fact->is_active ? 'btn-success' : 'btn-outline-secondary' }}">
                                            {{ $fact->is_active ? 'نشط' : 'غير نشط' }}
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <div class="action-btn-group">
                                        <a href="{{ route('admin.bot-knowledge.marketing-facts.edit', $fact) }}" class="action-btn action-btn--edit" title="تعديل">
                                            <i class="ri-edit-line"></i>
                                        </a>
                                        <form action="{{ route('admin.bot-knowledge.marketing-facts.destroy', $fact) }}" method="POST" class="d-inline" onsubmit="return confirm('حذف هذه الحقيقة؟')">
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
                                        <div class="empty-state-icon"><i class="ri-megaphone-line"></i></div>
                                        <h5 class="fw-bold mb-2">لا توجد حقائق تسويقية بعد</h5>
                                        <p class="text-muted mb-3">أضف عروضاً أو أسعاراً دقيقة يلتزم بها المجيب الآلي حرفياً.</p>
                                        <a href="{{ route('admin.bot-knowledge.marketing-facts.create') }}" class="btn btn-primary btn-sm">
                                            <i class="ri-add-line me-1"></i> حقيقة جديدة
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($facts->hasPages())
                <div class="card-footer">{{ $facts->links() }}</div>
            @endif
        </div>

    </div>
</div>
@endsection
