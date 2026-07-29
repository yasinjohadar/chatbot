@extends('admin.layouts.master')

@section('page-title', 'مصدر معرفة جديد')

@section('content')
<div class="main-content app-content">
    <div class="container-fluid">
        @include('admin.partials.ui.alerts')
        @include('admin.partials.ui.page-header', [
            'breadcrumbs' => [
                ['label' => 'لوحة التحكم', 'url' => route('admin.dashboard')],
                ['label' => 'مصادر المعرفة', 'url' => route('admin.bot-knowledge.sources.index')],
                ['label' => 'جديد'],
            ],
            'title' => 'إضافة مصدر معرفة',
        ])

        <div class="card custom-card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.bot-knowledge.sources.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">الاسم</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">النوع</label>
                            <select name="type" id="source_type" class="form-select" required>
                                <option value="url" @selected(old('type') === 'url')>رابط صفحة واحدة</option>
                                <option value="site" @selected(old('type', 'site') === 'site')>موقع توثيق (زحف)</option>
                                <option value="upload" @selected(old('type') === 'upload')>رفع ملف</option>
                            </select>
                        </div>
                        <div class="col-md-12" id="uri_field">
                            <label class="form-label">الرابط</label>
                            <input type="url" name="source_uri" class="form-control" value="{{ old('source_uri') }}" placeholder="https://docs.example.com/">
                            <div class="form-text">لموقع توثيق: ضع رابط الجذر. لصفحة واحدة: ضع رابط الصفحة مباشرة.</div>
                        </div>
                        <div class="col-md-12 d-none" id="file_field">
                            <label class="form-label">الملف (txt / md / pdf)</label>
                            <input type="file" name="file" class="form-control" accept=".txt,.md,.pdf">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">ربط بنطاق (اختياري)</label>
                            <select name="bot_domain_id" class="form-select">
                                <option value="">— بدون —</option>
                                @foreach($domains as $domain)
                                    <option value="{{ $domain->id }}" @selected(old('bot_domain_id') == $domain->id)>{{ $domain->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">أقصى صفحات (للزحف)</label>
                            <input type="number" name="max_pages" class="form-control" value="{{ old('max_pages', 50) }}" min="1" max="200">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">تحديث كل (ساعات)</label>
                            <input type="number" name="refresh_hours" class="form-control" value="{{ old('refresh_hours', 168) }}" min="1" max="8760">
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', true))>
                                <label class="form-check-label" for="is_active">مفعّل</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="sync_now" id="sync_now" value="1" @checked(old('sync_now', true))>
                                <label class="form-check-label" for="sync_now">مزامنة فورية في الطابور</label>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">حفظ</button>
                        <a href="{{ route('admin.bot-knowledge.sources.index') }}" class="btn btn-light">إلغاء</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    const type = document.getElementById('source_type');
    const uriField = document.getElementById('uri_field');
    const fileField = document.getElementById('file_field');
    function refresh() {
        const isUpload = type.value === 'upload';
        uriField.classList.toggle('d-none', isUpload);
        fileField.classList.toggle('d-none', !isUpload);
    }
    type.addEventListener('change', refresh);
    refresh();
})();
</script>
@endsection
