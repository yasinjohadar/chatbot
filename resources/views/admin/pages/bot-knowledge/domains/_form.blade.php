@php($domain = $domain ?? null)

<div class="mb-3">
    <label for="name" class="form-label">اسم النطاق <span class="text-danger">*</span></label>
    <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
           value="{{ old('name', $domain->name ?? '') }}" required placeholder="مثال: القبول والتسجيل">
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="description" class="form-label">الوصف</label>
    <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="3">{{ old('description', $domain->description ?? '') }}</textarea>
    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="sort_order" class="form-label">ترتيب العرض</label>
    <input type="number" min="0" class="form-control @error('sort_order') is-invalid @enderror" id="sort_order" name="sort_order"
           value="{{ old('sort_order', $domain->sort_order ?? 0) }}">
    @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
               {{ old('is_active', $domain->is_active ?? true) ? 'checked' : '' }}>
        <label class="form-check-label" for="is_active">نشط</label>
    </div>
</div>
