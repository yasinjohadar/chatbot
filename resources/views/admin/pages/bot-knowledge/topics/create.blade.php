@extends('admin.layouts.master')

@section('page-title', 'موضوع جديد')

@section('content')
<div class="main-content app-content">
    <div class="container-fluid">

        @include('admin.partials.ui.alerts')

        @include('admin.partials.ui.page-header', [
            'breadcrumbs' => [
                ['label' => 'لوحة التحكم', 'url' => route('admin.dashboard')],
                ['label' => 'مجيب آلي', 'url' => route('admin.bot-knowledge.topics.index')],
                ['label' => 'موضوع جديد'],
            ],
            'title' => 'موضوع جديد',
            'actions' => '<a href="' . route('admin.bot-knowledge.topics.index') . '" class="btn btn-light border btn-wave"><i class="ri-arrow-right-line me-1"></i> رجوع</a>',
        ])

        @if($domains->isEmpty())
            <div class="alert alert-warning">
                يجب إضافة <a href="{{ route('admin.bot-knowledge.domains.create') }}">نطاق</a> واحد على الأقل قبل إضافة مواضيع.
            </div>
        @endif

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card custom-card form-card">
                    <div class="card-body">
                        <form action="{{ route('admin.bot-knowledge.topics.store') }}" method="POST">
                            @csrf
                            @include('admin.pages.bot-knowledge.topics._form')
                            <div class="d-flex gap-2 flex-wrap">
                                <button type="submit" class="btn btn-primary btn-lg px-4"><i class="ri-save-line me-1"></i> حفظ</button>
                                <a href="{{ route('admin.bot-knowledge.topics.index') }}" class="btn btn-light border btn-lg px-4">إلغاء</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
