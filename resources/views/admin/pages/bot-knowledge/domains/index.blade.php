@extends('admin.layouts.master')

@section('page-title', 'نطاقات المجيب الآلي')

@section('content')
<div class="main-content app-content">
    <div class="container-fluid">

        @include('admin.partials.ui.alerts')

        @include('admin.partials.ui.page-header', [
            'breadcrumbs' => [
                ['label' => 'لوحة التحكم', 'url' => route('admin.dashboard')],
                ['label' => 'مجيب آلي'],
                ['label' => 'النطاقات'],
            ],
            'title' => 'نطاقات المعرفة',
            'subtitle' => 'النطاقات المسموح للمجيب الآلي بالإجابة ضمنها فقط',
            'actions' => '<a href="' . route('admin.bot-knowledge.domains.create') . '" class="btn btn-primary btn-wave"><i class="ri-add-line me-1"></i> نطاق جديد</a>',
        ])

        <div class="card custom-card data-table-card">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="fw-bold fs-16">قائمة النطاقات</span>
                <span class="table-count-badge">{{ $domains->total() }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table data-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>الاسم</th>
                                <th>الوصف</th>
                                <th>المواضيع</th>
                                <th>الترتيب</th>
                                <th>الحالة</th>
                                <th style="width: 140px;">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($domains as $domain)
                            <tr>
                                <td class="text-muted fw-medium">{{ $domain->id }}</td>
                                <td class="fw-medium">{{ $domain->name }}</td>
                                <td class="text-muted">{{ Str::limit($domain->description, 60) ?: '—' }}</td>
                                <td><span class="badge-soft badge-soft-primary">{{ $domain->topics_count }}</span></td>
                                <td>{{ $domain->sort_order }}</td>
                                <td>
                                    <form action="{{ route('admin.bot-knowledge.domains.toggle-active', $domain) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm {{ $domain->is_active ? 'btn-success' : 'btn-outline-secondary' }}">
                                            {{ $domain->is_active ? 'نشط' : 'غير نشط' }}
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <div class="action-btn-group">
                                        <a href="{{ route('admin.bot-knowledge.domains.edit', $domain) }}" class="action-btn action-btn--edit" title="تعديل">
                                            <i class="ri-edit-line"></i>
                                        </a>
                                        <form action="{{ route('admin.bot-knowledge.domains.destroy', $domain) }}" method="POST" class="d-inline" onsubmit="return confirm('حذف هذا النطاق؟ سيتم حذف مواضيعه أيضاً.')">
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
                                        <div class="empty-state-icon"><i class="ri-compass-3-line"></i></div>
                                        <h5 class="fw-bold mb-2">لا توجد نطاقات بعد</h5>
                                        <p class="text-muted mb-3">أضف نطاقاً لتحديد الموضوعات التي يمكن للمجيب الآلي الإجابة عنها.</p>
                                        <a href="{{ route('admin.bot-knowledge.domains.create') }}" class="btn btn-primary btn-sm">
                                            <i class="ri-add-line me-1"></i> نطاق جديد
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($domains->hasPages())
                <div class="card-footer">{{ $domains->links() }}</div>
            @endif
        </div>

    </div>
</div>
@endsection
