@php($fact = $fact ?? null)

<div class="mb-3">
    <label for="title" class="form-label">العنوان <span class="text-danger">*</span></label>
    <input type="text" class="form-control @error('title') is-invalid @enderror" id="title" name="title"
           value="{{ old('title', $fact->title ?? '') }}" required placeholder="مثال: عرض التسجيل المبكر">
    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="exact_text" class="form-label">النص الدقيق <span class="text-danger">*</span></label>
    <textarea class="form-control @error('exact_text') is-invalid @enderror" id="exact_text" name="exact_text" rows="3" required
              placeholder="النص الحرفي الذي يجب استخدامه دون تغيير أو تقدير">{{ old('exact_text', $fact->exact_text ?? '') }}</textarea>
    <small class="text-muted">يجب على المجيب الآلي نقل هذا النص كما هو دون اختلاق أرقام أو تفاصيل إضافية.</small>
    @error('exact_text')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label for="priority" class="form-label">الأولوية</label>
        <input type="number" min="0" max="1000" class="form-control @error('priority') is-invalid @enderror" id="priority" name="priority"
               value="{{ old('priority', $fact->priority ?? 0) }}">
        <small class="text-muted">الأعلى يظهر أولاً في التعليمات.</small>
        @error('priority')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label for="starts_at" class="form-label">تاريخ البدء (اختياري)</label>
        <input type="date" class="form-control @error('starts_at') is-invalid @enderror" id="starts_at" name="starts_at"
               value="{{ old('starts_at', optional($fact?->starts_at)->format('Y-m-d')) }}">
        @error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label for="ends_at" class="form-label">تاريخ الانتهاء (اختياري)</label>
        <input type="date" class="form-control @error('ends_at') is-invalid @enderror" id="ends_at" name="ends_at"
               value="{{ old('ends_at', optional($fact?->ends_at)->format('Y-m-d')) }}">
        @error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="mb-3">
    <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
               {{ old('is_active', $fact->is_active ?? true) ? 'checked' : '' }}>
        <label class="form-check-label" for="is_active">نشط</label>
    </div>
</div>
