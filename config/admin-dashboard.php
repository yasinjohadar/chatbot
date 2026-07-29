<?php

return [
    'shortcuts' => [
        [
            'title' => 'المستخدمون',
            'description' => 'إدارة المستخدمين',
            'route' => 'admin.users.index',
            'icon' => 'ri-group-line',
            'icon_color' => 'primary',
            'permission' => 'user-list',
        ],
        [
            'title' => 'الصلاحيات',
            'description' => 'إدارة الأدوار والصلاحيات',
            'route' => 'admin.roles.index',
            'icon' => 'ri-shield-check-line',
            'icon_color' => 'success',
        ],
        [
            'title' => 'إعدادات الموقع',
            'description' => 'إعدادات عامة للموقع',
            'route' => 'admin.settings.site.index',
            'icon' => 'ri-settings-3-line',
            'icon_color' => 'secondary',
        ],
        [
            'title' => 'الذكاء الاصطناعي',
            'description' => 'مزودو AI والإعدادات',
            'route' => 'admin.ai.settings.index',
            'icon' => 'ri-robot-line',
            'icon_color' => 'primary',
        ],
        [
            'title' => 'واتساب',
            'description' => 'رسائل واتساب',
            'route' => 'admin.whatsapp-messages.index',
            'icon' => 'ri-whatsapp-line',
            'icon_color' => 'success',
        ],
        [
            'title' => 'الوسائط',
            'description' => 'مكتبة الوسائط',
            'route' => 'admin.media.index',
            'icon' => 'ri-image-line',
            'icon_color' => 'info',
            'permission' => 'media-list',
        ],
        [
            'title' => 'النسخ الاحتياطي',
            'description' => 'إدارة النسخ الاحتياطية',
            'route' => 'admin.backups.index',
            'icon' => 'ri-database-2-line',
            'icon_color' => 'danger',
        ],
    ],
];
