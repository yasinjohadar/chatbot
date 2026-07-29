@extends('admin.layouts.master')

@section('page-title', 'تعديل مصدر معرفة')

@section('content')
<div class="main-content app-content">
    <div class="container-fluid">
        @include('admin.partials.ui.alerts')
        @include('admin.partials.ui.page-header', [
            'breadcrumbs' => [
                ['label' => 'مصادر المعرفة', 'url' => route('admin.bot-knowledge.sources.index')],
                ['label' => 'تعديل'],
            ],
            'title' => 'تعديل: ' . $source->name,
        ])

        <div class="card custom-card">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.bot-knowledge.sources.update', $source) }}">
                    @csrf
                    @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">الاسم</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $source->name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">النوع</label>
                            <input type="text" class="form-control" value="{{ $source->typeLabel() }}" disabled>
                        </div>
                        @if(in_array($source->type, ['url', 'site']))
                        <div class="col-md-12">
                            <label class="form-label">الرابط</label>
                            <input type="url" name="source_uri" class="form-control" value="{{ old('source_uri', $source->source_uri) }}" required>
                        </div>
                        @endif
                        <div class="col-md-4">
                            <label class="form-label">ربط بنطاق</label>
                            <select name="bot_domain_id" class="form-select">
                                <option value="">— بدون —</option>
                                @foreach($domains as $domain)
                                    <option value="{{ $domain->id }}" @selected(old('bot_domain_id', $source->bot_domain_id) == $domain->id)>{{ $domain->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">أقصى صفحات</label>
                            <input type="number" name="max_pages" class="form-control" value="{{ old('max_pages', $source->max_pages) }}" min="1" max="200">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">تحديث كل (ساعات)</label>
                            <input type="number" name="refresh_hours" class="form-control" value="{{ old('refresh_hours', $source->refresh_hours) }}" min="1">
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $source->is_active))>
                                <label class="form-check-label" for="is_active">مفعّل</label>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">حفظ</button>
                        <a href="{{ route('admin.bot-knowledge.sources.index') }}" class="btn btn-light">رجوع</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
