@extends('admin.layouts.master')

@section('page-title', 'مواضيع المجيب الآلي')

@section('content')
<div class="main-content app-content">
    <div class="container-fluid">

        @include('admin.partials.ui.alerts')

        @include('admin.partials.ui.page-header', [
            'breadcrumbs' => [
                ['label' => 'لوحة التحكم', 'url' => route('admin.dashboard')],
                ['label' => 'مجيب آلي'],
                ['label' => 'المواضيع'],
            ],
            'title' => 'المواضيع',
            'subtitle' => 'مواضيع فرعية ضمن كل نطاق مع كلمات مفتاحية وإرشادات رد',
            'actions' => '<a href="' . route('admin.bot-knowledge.topics.create') . '" class="btn btn-primary btn-wave"><i class="ri-add-line me-1"></i> موضوع جديد</a>',
        ])

        <div class="card custom-card data-table-card">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="fw-bold fs-16">قائمة المواضيع</span>
                <span class="table-count-badge">{{ $topics->total() }}</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table data-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>النطاق</th>
                                <th>الموضوع</th>
                                <th>الكلمات المفتاحية</th>
                                <th>الحالة</th>
                                <th style="width: 140px;">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topics as $topic)
                            <tr>
                                <td class="text-muted fw-medium">{{ $topic->id }}</td>
                                <td><span class="badge-soft badge-soft-primary">{{ $topic->domain?->name ?? '—' }}</span></td>
                                <td class="fw-medium">{{ $topic->name }}</td>
                                <td class="text-muted">{{ Str::limit(implode('، ', $topic->keywordsList()), 60) ?: '—' }}</td>
                                <td>
                                    <form action="{{ route('admin.bot-knowledge.topics.toggle-active', $topic) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm {{ $topic->is_active ? 'btn-success' : 'btn-outline-secondary' }}">
                                            {{ $topic->is_active ? 'نشط' : 'غير نشط' }}
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <div class="action-btn-group">
                                        <a href="{{ route('admin.bot-knowledge.topics.edit', $topic) }}" class="action-btn action-btn--edit" title="تعديل">
                                            <i class="ri-edit-line"></i>
                                        </a>
                                        <form action="{{ route('admin.bot-knowledge.topics.destroy', $topic) }}" method="POST" class="d-inline" onsubmit="return confirm('حذف هذا الموضوع؟')">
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
                                        <div class="empty-state-icon"><i class="ri-chat-3-line"></i></div>
                                        <h5 class="fw-bold mb-2">لا توجد مواضيع بعد</h5>
                                        <p class="text-muted mb-3">أضف نطاقاً أولاً ثم أضف مواضيعه.</p>
                                        <a href="{{ route('admin.bot-knowledge.topics.create') }}" class="btn btn-primary btn-sm">
                                            <i class="ri-add-line me-1"></i> موضوع جديد
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($topics->hasPages())
                <div class="card-footer">{{ $topics->links() }}</div>
            @endif
        </div>

    </div>
</div>
@endsection
