<?php

/**
 * سجل صلاحيات لوحة التحكم: التصنيفات، الأسماء التقنية، والتسميات العربية.
 */
return [
    'groups' => [
        'dashboard' => [
            'label' => 'لوحة التحكم',
            'permissions' => [
                'dashboard-view' => 'عرض لوحة التحكم',
            ],
        ],
        'roles' => [
            'label' => 'الأدوار والصلاحيات',
            'permissions' => [
                'role-list' => 'عرض قائمة الأدوار',
                'role-create' => 'إنشاء دور',
                'role-edit' => 'تعديل دور',
                'role-delete' => 'حذف دور',
            ],
        ],
        'users' => [
            'label' => 'المستخدمون',
            'permissions' => [
                'user-list' => 'عرض قائمة المستخدمين',
                'user-create' => 'إنشاء مستخدم',
                'user-edit' => 'تعديل مستخدم',
                'user-delete' => 'حذف مستخدم',
                'user-show' => 'عرض تفاصيل مستخدم',
                'user-toggle-status' => 'تفعيل/تعطيل مستخدم',
                'user-update-password' => 'تغيير كلمة مرور مستخدم',
            ],
        ],
        'settings_site' => [
            'label' => 'إعدادات الموقع',
            'permissions' => [
                'settings-site-view' => 'عرض إعدادات الموقع',
                'settings-site-edit' => 'تعديل إعدادات الموقع',
            ],
        ],
        'settings_email' => [
            'label' => 'إعدادات البريد',
            'permissions' => [
                'settings-email-list' => 'عرض إعدادات البريد',
                'settings-email-create' => 'إضافة إعداد بريد',
                'settings-email-edit' => 'تعديل إعداد بريد',
                'settings-email-delete' => 'حذف إعداد بريد',
                'settings-email-activate' => 'تفعيل إعداد بريد',
                'settings-email-test' => 'اختبار إعداد بريد',
            ],
        ],
        'storage' => [
            'label' => 'التخزين السحابي',
            'permissions' => [
                'storage-list' => 'عرض أماكن التخزين',
                'storage-create' => 'إضافة مكان تخزين',
                'storage-edit' => 'تعديل مكان تخزين',
                'storage-delete' => 'حذف مكان تخزين',
                'storage-test' => 'اختبار اتصال التخزين',
                'storage-analytics' => 'عرض إحصائيات التخزين',
            ],
        ],
        'storage_disk_mappings' => [
            'label' => 'ربط الأقراص',
            'permissions' => [
                'storage-disk-mapping-list' => 'عرض ربط الأقراص',
                'storage-disk-mapping-create' => 'إضافة ربط قرص',
                'storage-disk-mapping-edit' => 'تعديل ربط قرص',
                'storage-disk-mapping-delete' => 'حذف ربط قرص',
            ],
        ],
        'storage_settings' => [
            'label' => 'إعدادات التخزين',
            'permissions' => [
                'storage-settings-view' => 'عرض إعدادات التخزين',
                'storage-settings-edit' => 'تعديل إعدادات التخزين',
            ],
        ],
        'storage_migration' => [
            'label' => 'ترحيل التخزين',
            'permissions' => [
                'storage-migration-view' => 'عرض لوحة الترحيل',
                'storage-migration-run' => 'تشغيل الترحيل للسحابة',
            ],
        ],
        'media' => [
            'label' => 'إدارة الوسائط',
            'permissions' => [
                'media-list' => 'عرض الوسائط',
                'media-show' => 'عرض تفاصيل وسيط',
                'media-delete' => 'حذف وسيط',
                'media-sync' => 'مزامنة وسيط',
                'media-dead-letters' => 'إدارة فشل المزامنة',
                'media-monitoring-view' => 'لوحة مراقبة الوسائط',
            ],
        ],
        'backups' => [
            'label' => 'النسخ الاحتياطي',
            'permissions' => [
                'backup-list' => 'عرض النسخ الاحتياطية',
                'backup-create' => 'إنشاء نسخة احتياطية',
                'backup-delete' => 'حذف نسخة',
                'backup-download' => 'تنزيل نسخة',
                'backup-restore' => 'استعادة نسخة',
                'backup-run' => 'تشغيل نسخة يدوياً',
            ],
        ],
        'backup_schedules' => [
            'label' => 'جداول النسخ الاحتياطي',
            'permissions' => [
                'backup-schedule-list' => 'عرض الجداول',
                'backup-schedule-create' => 'إنشاء جدول',
                'backup-schedule-edit' => 'تعديل جدول',
                'backup-schedule-delete' => 'حذف جدول',
                'backup-schedule-execute' => 'تنفيذ جدول يدوياً',
            ],
        ],
        'backup_settings' => [
            'label' => 'إعدادات النسخ الاحتياطي',
            'permissions' => [
                'backup-settings-view' => 'عرض إعدادات النسخ',
                'backup-settings-edit' => 'تعديل إعدادات النسخ',
            ],
        ],
        'backup_storage' => [
            'label' => 'تخزين النسخ الاحتياطي',
            'permissions' => [
                'backup-storage-list' => 'عرض إعدادات التخزين',
                'backup-storage-create' => 'إضافة إعداد تخزين',
                'backup-storage-edit' => 'تعديل إعداد تخزين',
                'backup-storage-delete' => 'حذف إعداد تخزين',
                'backup-storage-test' => 'اختبار اتصال التخزين',
                'backup-storage-analytics' => 'إحصائيات تخزين النسخ',
            ],
        ],
        'ai_settings' => [
            'label' => 'الذكاء الاصطناعي — الإعدادات',
            'permissions' => [
                'ai-settings-view' => 'عرض إعدادات الذكاء الاصطناعي',
                'ai-settings-edit' => 'تعديل إعدادات الذكاء الاصطناعي',
            ],
        ],
        'ai_models' => [
            'label' => 'الذكاء الاصطناعي — الموديلات',
            'permissions' => [
                'ai-model-list' => 'عرض الموديلات',
                'ai-model-create' => 'إضافة موديل',
                'ai-model-edit' => 'تعديل موديل',
                'ai-model-delete' => 'حذف موديل',
                'ai-model-test' => 'اختبار اتصال موديل',
            ],
        ],
        'ai_content' => [
            'label' => 'الذكاء الاصطناعي — المحتوى',
            'permissions' => [
                'ai-content-summarize' => 'تلخيص نص',
                'ai-content-improve' => 'تحسين نص',
                'ai-content-grammar' => 'تدقيق لغوي',
            ],
        ],
        'whatsapp_settings' => [
            'label' => 'واتساب — إعدادات عامة',
            'permissions' => [
                'whatsapp-settings-view' => 'عرض إعدادات واتساب',
                'whatsapp-settings-edit' => 'تعديل إعدادات واتساب',
                'whatsapp-settings-test' => 'اختبار اتصال واتساب',
            ],
        ],
        'whatsapp_messages' => [
            'label' => 'واتساب — الرسائل',
            'permissions' => [
                'whatsapp-message-list' => 'عرض الرسائل',
                'whatsapp-message-send' => 'إرسال رسالة',
                'whatsapp-message-broadcast' => 'بث جماعي',
                'whatsapp-message-show' => 'عرض تفاصيل رسالة',
                'whatsapp-message-retry' => 'إعادة إرسال رسالة',
            ],
        ],
        'evolution_api' => [
            'label' => 'واتساب — Evolution API',
            'permissions' => [
                'evolution-settings-view' => 'عرض إعدادات Evolution',
                'evolution-settings-edit' => 'تعديل إعدادات Evolution',
                'evolution-instances-manage' => 'إدارة أرقام Evolution',
                'evolution-send' => 'إرسال عبر Evolution',
                'evolution-webhook-manage' => 'إدارة Webhook Evolution',
            ],
        ],
        'bot_knowledge' => [
            'label' => 'مجيب آلي — المعرفة',
            'permissions' => [
                'bot-knowledge-view' => 'عرض قاعدة المعرفة',
                'bot-knowledge-edit' => 'تعديل قاعدة المعرفة',
            ],
        ],
        'legacy' => [
            'label' => 'صلاحيات قديمة (للتوافق)',
            'permissions' => [
                'settings-manage' => 'إدارة الإعدادات (عام)',
                'reports-view' => 'عرض التقارير',
            ],
        ],
    ],
];
