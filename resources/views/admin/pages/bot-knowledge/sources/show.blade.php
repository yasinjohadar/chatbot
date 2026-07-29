@extends('admin.layouts.master')

@section('page-title', $source->name)

@section('content')
<div class="main-content app-content">
    <div class="container-fluid">
        @include('admin.partials.ui.alerts')
        @include('admin.partials.ui.page-header', [
            'breadcrumbs' => [
                ['label' => 'مصادر المعرفة', 'url' => route('admin.bot-knowledge.sources.index')],
                ['label' => $source->name],
            ],
            'title' => $source->name,
            'actions' => '<form action="' . route('admin.bot-knowledge.sources.sync', $source) . '" method="POST" class="d-inline">' . csrf_field() . '<button class="btn btn-primary btn-wave"><i class="ri-refresh-line me-1"></i> مزامنة</button></form>
                <form action="' . route('admin.bot-knowledge.sources.sync-now', $source) . '" method="POST" class="d-inline">' . csrf_field() . '<button class="btn btn-outline-secondary btn-wave">مزامنة فورية (بدون طابور)</button></form>',
        ])

        <div class="row g-3 mb-3">
            <div class="col-md-3"><div class="card custom-card"><div class="card-body"><div class="text-muted">النوع</div><div class="fw-bold">{{ $source->typeLabel() }}</div></div></div></div>
            <div class="col-md-3"><div class="card custom-card"><div class="card-body"><div class="text-muted">الحالة</div><div class="fw-bold">{{ $source->sync_status }}</div></div></div></div>
            <div class="col-md-3"><div class="card custom-card"><div class="card-body"><div class="text-muted">الصفحات</div><div class="fw-bold">{{ $source->pages_count }}</div></div></div></div>
            <div class="col-md-3"><div class="card custom-card"><div class="card-body"><div class="text-muted">القطع</div><div class="fw-bold">{{ $chunksCount }}</div></div></div></div>
        </div>

        @if($source->last_error)
            <div class="alert alert-danger">{{ $source->last_error }}</div>
        @endif

        <div class="card custom-card">
            <div class="card-header fw-bold">الصفحات المستخرجة (آخر 50)</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>العنوان</th><th>الرابط</th><th>الحروف</th><th>الحالة</th></tr></thead>
                        <tbody>
                            @forelse($source->pages as $page)
                            <tr>
                                <td>{{ $page->title ?: '—' }}</td>
                                <td class="small text-truncate" style="max-width:360px">{{ $page->url ?: '—' }}</td>
                                <td>{{ mb_strlen($page->content) }}</td>
                                <td>{{ $page->status }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">لا صفحات بعد — نفّذ المزامنة</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
