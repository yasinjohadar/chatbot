@extends('admin.layouts.master')

@section('page-title', 'رفع مستند')

@section('content')
<div class="main-content app-content">
    <div class="container-fluid">

        @include('admin.partials.ui.alerts')

        @include('admin.partials.ui.page-header', [
            'breadcrumbs' => [
                ['label' => 'لوحة التحكم', 'url' => route('admin.dashboard')],
                ['label' => 'مجيب آلي', 'url' => route('admin.bot-knowledge.documents.index')],
                ['label' => 'رفع مستند'],
            ],
            'title' => 'رفع مستند معرفة',
            'actions' => '<a href="' . route('admin.bot-knowledge.documents.index') . '" class="btn btn-light border btn-wave"><i class="ri-arrow-right-line me-1"></i> رجوع</a>',
        ])

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card custom-card form-card">
                    <div class="card-body">
                        <div class="alert alert-info">
                            الصيغ المدعومة: <strong>.txt</strong> و <strong>.md</strong> (أفضل نتيجة)، و <strong>.pdf</strong> (استخراج مبدئي — قد لا يعمل مع كل ملفات PDF).
                            الحد الأقصى لحجم الملف 10 ميجابايت.
                        </div>
                        <form action="{{ route('admin.bot-knowledge.documents.store') }}" method="POST" enctype="multipart/form-data">
                            @csrf

                            <div class="mb-3">
                                <label for="title" class="form-label">عنوان المستند <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('title') is-invalid @enderror" id="title" name="title"
                                       value="{{ old('title') }}" required placeholder="مثال: دليل الأسعار 2026">
                                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="mb-3">
                                <label for="file" class="form-label">الملف <span class="text-danger">*</span></label>
                                <input type="file" class="form-control @error('file') is-invalid @enderror" id="file" name="file" accept=".txt,.md,.pdf" required>
                                @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="d-flex gap-2 flex-wrap">
                                <button type="submit" class="btn btn-primary btn-lg px-4"><i class="ri-upload-line me-1"></i> رفع ومعالجة</button>
                                <a href="{{ route('admin.bot-knowledge.documents.index') }}" class="btn btn-light border btn-lg px-4">إلغاء</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
