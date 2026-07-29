@extends('admin.layouts.master')

@section('page-title', 'إعدادات WhatsApp')

@section('content')
<div class="main-content app-content">
    <div class="container-fluid">

        @include('admin.partials.ui.alerts')

        @include('admin.partials.ui.page-header', [
            'breadcrumbs' => [
                ['label' => 'لوحة التحكم', 'url' => route('admin.dashboard')],
                ['label' => 'الإعدادات'],
                ['label' => 'واتساب'],
            ],
            'title' => 'إعدادات WhatsApp',
            'subtitle' => 'الإعدادات العامة والرد التلقائي (المزود: Evolution API فقط)',
            'actions' => '<a href="' . route('admin.evolution-api.settings.index') . '" class="btn btn-outline-success">'
                . '<i class="ri-settings-3-line me-1"></i> إعدادات اتصال Evolution API</a>',
        ])

        <div class="row">
            <div class="col-xl-12">
                <div class="card custom-card form-card">
                    <div class="card-header">
                        <h6 class="mb-0 fw-semibold fs-15"><i class="ri-whatsapp-line me-1 text-primary"></i> إعدادات WhatsApp</h6>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info d-flex align-items-center gap-2 mb-4">
                            <i class="ri-information-line fs-18"></i>
                            <div>
                                المزود الوحيد المدعوم هو <strong>Evolution API</strong>. لإدارة رابط السيرفر، مفتاح API، و Instance
                                الافتراضي، انتقل إلى
                                <a href="{{ route('admin.evolution-api.settings.index') }}">إعدادات Evolution API</a>
                                أو <a href="{{ route('admin.evolution-api.instances.index') }}">قائمة Instances</a>.
                            </div>
                        </div>

                        <form action="{{ route('admin.whatsapp-settings.update') }}" method="POST" id="whatsapp-settings-form">
                            @csrf

                            <!-- General Settings -->
                            <div class="card custom-card form-card border mb-4">
                                <div class="card-header">
                                    <h6 class="mb-0 fw-semibold fs-15">
                                        <i class="ri-settings-3-line me-1 text-primary"></i> الإعدادات العامة
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">تفعيل WhatsApp</label>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox"
                                                       name="whatsapp_enabled"
                                                       id="whatsapp_enabled"
                                                       value="1"
                                                       {{ ($settings['whatsapp_enabled'] ?? false) ? 'checked' : '' }}>
                                                <label class="form-check-label" for="whatsapp_enabled">
                                                    تفعيل خدمة WhatsApp
                                                </label>
                                            </div>
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Timeout (بالثواني)</label>
                                            <input type="number"
                                                   class="form-control"
                                                   name="timeout"
                                                   id="timeout"
                                                   value="{{ old('timeout', $settings['timeout'] ?? 30) }}"
                                                   min="1"
                                                   max="300">
                                            @error('timeout')
                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Delay / Rate-limit Settings -->
                            <div class="card custom-card form-card border mb-4">
                                <div class="card-header">
                                    <h6 class="mb-0 fw-semibold fs-15">
                                        <i class="ri-timer-line me-1 text-primary"></i> إعدادات التأخير والحدود
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">تأخير بين الرسائل (ثانية)</label>
                                            <input type="number" class="form-control" name="delay_between_messages"
                                                   value="{{ old('delay_between_messages', $settings['delay_between_messages'] ?? 3) }}" min="1" max="60">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">تأخير بين الرسائل الجماعية (ثانية)</label>
                                            <input type="number" class="form-control" name="delay_between_broadcasts"
                                                   value="{{ old('delay_between_broadcasts', $settings['delay_between_broadcasts'] ?? 5) }}" min="1" max="60">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">أقصى عدد رسائل بالدقيقة</label>
                                            <input type="number" class="form-control" name="max_messages_per_minute"
                                                   value="{{ old('max_messages_per_minute', $settings['max_messages_per_minute'] ?? 20) }}" min="1" max="100">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="random_delay_enabled" value="1"
                                                       id="random_delay_enabled"
                                                       {{ ($settings['random_delay_enabled'] ?? true) ? 'checked' : '' }}>
                                                <label class="form-check-label" for="random_delay_enabled">تفعيل تأخير عشوائي</label>
                                            </div>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">أقل تأخير عشوائي (ثانية)</label>
                                            <input type="number" class="form-control" name="min_delay"
                                                   value="{{ old('min_delay', $settings['min_delay'] ?? 2) }}" min="0" max="30">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">أقصى تأخير عشوائي (ثانية)</label>
                                            <input type="number" class="form-control" name="max_delay"
                                                   value="{{ old('max_delay', $settings['max_delay'] ?? 5) }}" min="0" max="30">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Auto Reply Settings -->
                            <div class="card custom-card form-card border mb-4">
                                <div class="card-header">
                                    <h6 class="mb-0 fw-semibold fs-15">
                                        <i class="ri-reply-line me-1 text-primary"></i> إعدادات الرد التلقائي
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox"
                                                       name="auto_reply"
                                                       id="auto_reply"
                                                       value="1"
                                                       {{ ($settings['auto_reply'] ?? false) ? 'checked' : '' }}>
                                                <label class="form-check-label" for="auto_reply">
                                                    <strong>تفعيل الرد التلقائي</strong>
                                                </label>
                                            </div>
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox"
                                                       name="auto_reply_use_ai"
                                                       id="auto_reply_use_ai"
                                                       value="1"
                                                       {{ ($settings['auto_reply_use_ai'] ?? false) ? 'checked' : '' }}>
                                                <label class="form-check-label" for="auto_reply_use_ai">
                                                    <strong>استخدام الذكاء الاصطناعي للرد</strong>
                                                </label>
                                            </div>
                                            <small class="text-muted">
                                                يعتمد على النموذج المضبوط في
                                                <a href="{{ route('admin.ai.settings.index') }}">إعدادات الذكاء الاصطناعي</a>
                                                وقاعدة المعرفة في <a href="{{ route('admin.bot-knowledge.domains.index') }}">مجيب آلي</a>.
                                            </small>
                                        </div>

                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">رسالة الرد التلقائي (عند تعطيل الذكاء الاصطناعي)</label>
                                            <textarea class="form-control"
                                                      name="auto_reply_message"
                                                      id="auto_reply_message"
                                                      rows="3">{{ old('auto_reply_message', $settings['auto_reply_message'] ?? 'شكراً لك، تم استلام رسالتك. سنرد عليك قريباً.') }}</textarea>
                                            @error('auto_reply_message')
                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">تعليمات إضافية للذكاء الاصطناعي (اختياري)</label>
                                            <textarea class="form-control"
                                                      name="auto_reply_ai_system_prompt"
                                                      id="auto_reply_ai_system_prompt"
                                                      rows="3"
                                                      placeholder="اتركه فارغاً لاستخدام التعليمات الافتراضية">{{ old('auto_reply_ai_system_prompt', $settings['auto_reply_ai_system_prompt'] ?? '') }}</textarea>
                                            <small class="text-muted">يُضاف فوق النطاقات والمواضيع المعرَّفة في «مجيب آلي».</small>
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Instance المخصص للرد التلقائي (اختياري)</label>
                                            <input type="text" class="form-control" name="auto_reply_evolution_instance"
                                                   value="{{ old('auto_reply_evolution_instance', $settings['auto_reply_evolution_instance'] ?? '') }}"
                                                   placeholder="اتركه فارغاً لاستخدام Instance الافتراضي">
                                        </div>

                                        <div class="col-md-3 mb-3">
                                            <label class="form-label">تأخير أولي أدنى (ثانية)</label>
                                            <input type="number" class="form-control" name="auto_reply_initial_delay_min"
                                                   value="{{ old('auto_reply_initial_delay_min', $settings['auto_reply_initial_delay_min'] ?? 2) }}" min="0" max="60">
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label class="form-label">تأخير أولي أقصى (ثانية)</label>
                                            <input type="number" class="form-control" name="auto_reply_initial_delay_max"
                                                   value="{{ old('auto_reply_initial_delay_max', $settings['auto_reply_initial_delay_max'] ?? 5) }}" min="0" max="60">
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label class="form-label">مدة الكتابة (typing)</label>
                                            <input type="number" class="form-control" name="auto_reply_typing_duration"
                                                   value="{{ old('auto_reply_typing_duration', $settings['auto_reply_typing_duration'] ?? 3) }}" min="0" max="30">
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label class="form-label">مهلة تجميع الرسائل (debounce)</label>
                                            <input type="number" class="form-control" name="auto_reply_debounce_seconds"
                                                   value="{{ old('auto_reply_debounce_seconds', $settings['auto_reply_debounce_seconds'] ?? 8) }}" min="1" max="120">
                                        </div>

                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">أقصى عدد أجزاء للرد</label>
                                            <input type="number" class="form-control" name="auto_reply_max_chunks"
                                                   value="{{ old('auto_reply_max_chunks', $settings['auto_reply_max_chunks'] ?? 3) }}" min="1" max="10">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">أقصى طول لكل جزء (حرف)</label>
                                            <input type="number" class="form-control" name="auto_reply_chunk_max_chars"
                                                   value="{{ old('auto_reply_chunk_max_chars', $settings['auto_reply_chunk_max_chars'] ?? 350) }}" min="50" max="2000">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">فترة تهدئة لكل جهة اتصال (ثانية)</label>
                                            <input type="number" class="form-control" name="auto_reply_contact_cooldown"
                                                   value="{{ old('auto_reply_contact_cooldown', $settings['auto_reply_contact_cooldown'] ?? 45) }}" min="0" max="600">
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">رقم اختبار الرد التلقائي (اختياري)</label>
                                            <input type="text" class="form-control" name="auto_reply_test_phone"
                                                   value="{{ old('auto_reply_test_phone', $settings['auto_reply_test_phone'] ?? '') }}"
                                                   placeholder="+9665xxxxxxxx">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="d-flex justify-content-between flex-wrap gap-2 pt-2">
                                <button type="button" class="btn btn-light border" id="test-connection-btn">
                                    <i class="ri-plug-line me-1"></i> اختبار اتصال Evolution
                                </button>
                                <button type="submit" class="btn btn-primary btn-wave">
                                    <i class="ri-save-line me-1"></i> حفظ الإعدادات
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Test Connection Modal -->
<div class="modal fade modal-user-action" id="testConnectionModal" tabindex="-1" aria-labelledby="testConnectionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="testConnectionModalLabel">اختبار الاتصال</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="modal-body">
                <div id="test-connection-result"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" id="close-test-modal-btn">إغلاق</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const testConnectionBtn = document.getElementById('test-connection-btn');

    let testConnectionModal = null;
    const modalElement = document.getElementById('testConnectionModal');
    if (modalElement && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        testConnectionModal = new bootstrap.Modal(modalElement, {
            backdrop: true,
            keyboard: true,
            focus: true
        });

        modalElement.querySelectorAll('[data-bs-dismiss="modal"], #close-test-modal-btn').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                testConnectionModal?.hide();
            });
        });
    }

    let isTesting = false;
    if (testConnectionBtn) {
        testConnectionBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();

            if (isTesting) {
                return;
            }

            isTesting = true;
            testConnectionBtn.disabled = true;

            const resultDiv = document.getElementById('test-connection-result');

            if (resultDiv) {
                resultDiv.innerHTML = '<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">جاري الاختبار...</span></div><p class="mt-2">جاري اختبار الاتصال...</p></div>';
            }

            testConnectionModal?.show();

            fetch('{{ route("admin.whatsapp-settings.test-connection") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(function(response) {
                if (!response.ok) {
                    throw new Error('HTTP error! status: ' + response.status);
                }
                return response.json();
            })
            .then(function(data) {
                if (resultDiv) {
                    if (data.success) {
                        resultDiv.innerHTML = '<div class="alert alert-success"><i class="ri-check-line me-2"></i>' + (data.message || 'تم الاتصال بنجاح!') + '</div>';
                    } else {
                        resultDiv.innerHTML = '<div class="alert alert-danger"><i class="ri-error-warning-line me-2"></i>' + (data.message || 'فشل الاتصال') + '</div>';
                    }
                }
            })
            .catch(function(error) {
                if (resultDiv) {
                    resultDiv.innerHTML = '<div class="alert alert-danger"><i class="ri-error-warning-line me-2"></i>حدث خطأ أثناء الاختبار: ' + error.message + '</div>';
                }
            })
            .finally(function() {
                isTesting = false;
                testConnectionBtn.disabled = false;
            });
        });
    }
});
</script>
@endpush
