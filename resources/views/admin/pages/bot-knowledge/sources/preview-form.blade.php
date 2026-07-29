@extends('admin.layouts.master')

@section('page-title', 'معاينة استرجاع المعرفة')

@section('content')
<div class="main-content app-content">
    <div class="container-fluid">
        @include('admin.partials.ui.alerts')
        @include('admin.partials.ui.page-header', [
            'breadcrumbs' => [
                ['label' => 'مصادر المعرفة', 'url' => route('admin.bot-knowledge.sources.index')],
                ['label' => 'معاينة'],
            ],
            'title' => 'معاينة الاسترجاع (RAG)',
            'subtitle' => 'جرّب سؤالاً لترى المقاطع التي سيحقنها المجيب الآلي',
        ])

        <div class="card custom-card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.bot-knowledge.sources.preview') }}">
                    @csrf
                    <label class="form-label">السؤال</label>
                    <textarea name="question" class="form-control" rows="3" required placeholder="مثال: كيف أعرف قائمة في بايثون؟">{{ old('question') }}</textarea>
                    <button type="submit" class="btn btn-primary mt-3">استرجاع</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
