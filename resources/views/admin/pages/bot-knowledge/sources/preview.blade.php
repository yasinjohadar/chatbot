@extends('admin.layouts.master')

@section('page-title', 'نتيجة المعاينة')

@section('content')
<div class="main-content app-content">
    <div class="container-fluid">
        @include('admin.partials.ui.page-header', [
            'breadcrumbs' => [
                ['label' => 'معاينة', 'url' => route('admin.bot-knowledge.sources.preview-form')],
                ['label' => 'النتيجة'],
            ],
            'title' => 'نتيجة الاسترجاع',
            'actions' => '<a href="' . route('admin.bot-knowledge.sources.preview-form') . '" class="btn btn-light">سؤال آخر</a>',
        ])

        <div class="card custom-card mb-3">
            <div class="card-body">
                <div class="text-muted mb-1">السؤال</div>
                <div class="fw-bold">{{ $question }}</div>
            </div>
        </div>

        <div class="card custom-card mb-3">
            <div class="card-header fw-bold">المقاطع ({{ $chunks->count() }})</div>
            <div class="card-body">
                @forelse($chunks as $chunk)
                    <div class="border rounded p-3 mb-3">
                        <div class="small text-muted mb-1">
                            {{ $chunk->source?->name }}
                            @if($chunk->page?->title) — {{ $chunk->page->title }} @endif
                            @if($chunk->page?->url) | <a href="{{ $chunk->page->url }}" target="_blank" rel="noopener">المصدر</a> @endif
                        </div>
                        <div style="white-space: pre-wrap">{{ $chunk->content }}</div>
                    </div>
                @empty
                    <p class="text-muted mb-0">لم يُعثر على مقاطع. تأكد من مزامنة مصادر نشطة ووجود مفتاح embeddings في إعدادات AI.</p>
                @endforelse
            </div>
        </div>

        @if($formatted)
        <div class="card custom-card">
            <div class="card-header fw-bold">ما سيُحقن في الـ Prompt</div>
            <div class="card-body"><pre class="mb-0" style="white-space: pre-wrap">{{ $formatted }}</pre></div>
        </div>
        @endif
    </div>
</div>
@endsection
