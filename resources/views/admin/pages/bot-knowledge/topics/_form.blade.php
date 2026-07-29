@php($topic = $topic ?? null)

<div class="mb-3">
    <label for="bot_domain_id" class="form-label">النطاق <span class="text-danger">*</span></label>
    <select class="form-select @error('bot_domain_id') is-invalid @enderror" id="bot_domain_id" name="bot_domain_id" required>
        <option value="">اختر نطاقاً</option>
        @foreach($domains as $domain)
            <option value="{{ $domain->id }}" {{ (int) old('bot_domain_id', $topic->bot_domain_id ?? 0) === $domain->id ? 'selected' : '' }}>
                {{ $domain->name }}
            </option>
        @endforeach
    </select>
    @error('bot_domain_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="name" class="form-label">اسم الموضوع <span class="text-danger">*</span></label>
    <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
           value="{{ old('name', $topic->name ?? '') }}" required placeholder="مثال: رسوم التسجيل">
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="keywords" class="form-label">كلمات مفتاحية</label>
    <textarea class="form-control @error('keywords') is-invalid @enderror" id="keywords" name="keywords" rows="2"
              placeholder="افصل بينها بفاصلة أو سطر جديد">{{ old('keywords', implode(', ', $topic ? $topic->keywordsList() : [])) }}</textarea>
    <small class="text-muted">تساعد المجيب الآلي على ربط سؤال المستخدم بهذا الموضوع.</small>
    @error('keywords')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="reply_guidelines" class="form-label">إرشادات الرد</label>
    <textarea class="form-control @error('reply_guidelines') is-invalid @enderror" id="reply_guidelines" name="reply_guidelines" rows="4"
              placeholder="كيف يجب أن يجيب المجيب الآلي على أسئلة هذا الموضوع؟">{{ old('reply_guidelines', $topic->reply_guidelines ?? '') }}</textarea>
    @error('reply_guidelines')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="sort_order" class="form-label">ترتيب العرض</label>
    <input type="number" min="0" class="form-control @error('sort_order') is-invalid @enderror" id="sort_order" name="sort_order"
           value="{{ old('sort_order', $topic->sort_order ?? 0) }}">
    @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
               {{ old('is_active', $topic->is_active ?? true) ? 'checked' : '' }}>
        <label class="form-check-label" for="is_active">نشط</label>
    </div>
</div>
