export interface MenuItem {
    label: string;
    icon?: string;
    /** Colour modifier of the boxed icon (side-menu__icon--<tone>). */
    tone?: string;
    /** Ziggy route name. */
    route?: string;
    /** Route-name patterns that mark this item active (defaults to `route`). */
    active?: string[];
    permission?: string;
    children?: MenuItem[];
}

export const menu: MenuItem[] = [
    { label: 'لوحة التحكم', icon: 'ri-dashboard-3-line', tone: 'dashboard', route: 'admin.dashboard' },
    { label: 'المستخدمون', icon: 'ri-group-line', tone: 'users', route: 'admin.users.index', active: ['admin.users.*'] },
    { label: 'الصلاحيات', icon: 'ri-shield-user-line', tone: 'roles', route: 'admin.roles.index', active: ['admin.roles.*'] },
    {
        label: 'الإعدادات',
        icon: 'ri-settings-3-line',
        tone: 'settings',
        children: [
            { label: 'إعدادات الموقع', route: 'admin.settings.site.index', active: ['admin.settings.site.*'] },
            {
                label: 'الذكاء الاصطناعي',
                children: [
                    { label: 'المزودون والإعدادات', route: 'admin.ai.settings.index', active: ['admin.ai.settings.*'] },
                    { label: 'الموديلات', route: 'admin.ai.models.index', active: ['admin.ai.models.*'] },
                ],
            },
            {
                label: 'إعدادات البريد',
                children: [
                    { label: 'جميع الإعدادات', route: 'admin.settings.email.index' },
                    { label: 'إضافة إعداد', route: 'admin.settings.email.create' },
                ],
            },
            {
                label: 'واتساب',
                children: [
                    { label: 'الرسائل', route: 'admin.whatsapp-messages.index', active: ['admin.whatsapp-messages.*'] },
                    { label: 'صندوق المحادثات', route: 'admin.whatsapp-chats.inbox' },
                    { label: 'المحادثات المحوّلة', route: 'admin.whatsapp-chats.index' },
                    { label: 'العملاء المحتملون', route: 'admin.whatsapp-leads.index' },
                    { label: 'إحصائيات البوت', route: 'admin.whatsapp-stats.index' },
                    { label: 'مراجعة الردود', route: 'admin.whatsapp-review.index' },
                    { label: 'إعدادات عامة', route: 'admin.whatsapp-settings.index', active: ['admin.whatsapp-settings.*'] },
                    { label: 'إعدادات Evolution', route: 'admin.evolution-api.settings.index', active: ['admin.evolution-api.settings.*'] },
                    { label: 'أرقام Evolution', route: 'admin.evolution-api.instances.index', active: ['admin.evolution-api.instances.*'] },
                    { label: 'Webhook', route: 'admin.evolution-api.webhook.index', active: ['admin.evolution-api.webhook.*'] },
                    {
                        label: 'إرسال Evolution',
                        route: 'admin.evolution-api.send.text',
                        active: ['admin.evolution-api.send.*', 'admin.evolution-api.messages.*'],
                    },
                ],
            },
            {
                label: 'مجيب آلي',
                children: [
                    { label: 'النطاقات', route: 'admin.bot-knowledge.domains.index', active: ['admin.bot-knowledge.domains.*'] },
                    { label: 'المواضيع', route: 'admin.bot-knowledge.topics.index', active: ['admin.bot-knowledge.topics.*'] },
                    { label: 'حقائق تسويقية', route: 'admin.bot-knowledge.marketing-facts.index', active: ['admin.bot-knowledge.marketing-facts.*'] },
                    { label: 'أجوبة معتمدة', route: 'admin.bot-knowledge.approved-answers.index', active: ['admin.bot-knowledge.approved-answers.*'] },
                    { label: 'المستندات', route: 'admin.bot-knowledge.documents.index', active: ['admin.bot-knowledge.documents.*'] },
                    { label: 'مصادر المعرفة (RAG)', route: 'admin.bot-knowledge.sources.index' },
                    { label: 'معاينة الاسترجاع', route: 'admin.bot-knowledge.sources.preview-form', active: ['admin.bot-knowledge.sources.preview*'] },
                ],
            },
            {
                label: 'التخزين السحابي',
                children: [
                    { label: 'أماكن التخزين', route: 'admin.storage.index' },
                    { label: 'إضافة مكان', route: 'admin.storage.create' },
                    { label: 'الإحصائيات', route: 'admin.storage.analytics' },
                    { label: 'إعدادات التخزين', route: 'admin.settings.storage.index', active: ['admin.settings.storage.*'], permission: 'storage-settings-view' },
                    { label: 'ترحيل للسحابة', route: 'admin.storage-migration.index', active: ['admin.storage-migration.*'], permission: 'storage-migration-view' },
                    { label: 'الوسائط', route: 'admin.media.index', active: ['admin.media.index', 'admin.media.show'], permission: 'media-list' },
                    { label: 'مراقبة الوسائط', route: 'admin.media-monitoring.index', active: ['admin.media-monitoring.*'], permission: 'media-monitoring-view' },
                ],
            },
            { label: 'ربط الأقراص', route: 'admin.storage-disk-mappings.index', active: ['admin.storage-disk-mappings.*'] },
            {
                label: 'النسخ الاحتياطي',
                children: [
                    { label: 'النسخ الاحتياطية', route: 'admin.backups.index', active: ['admin.backups.index', 'admin.backups.show'] },
                    { label: 'إنشاء نسخة', route: 'admin.backups.create' },
                    { label: 'الجداول الزمنية', route: 'admin.backup-schedules.index', active: ['admin.backup-schedules.*'] },
                    { label: 'أماكن التخزين', route: 'admin.storage.index', active: ['admin.storage.*'] },
                    { label: 'إعدادات النسخ', route: 'admin.settings.backup.index', active: ['admin.settings.backup.*'], permission: 'backup-settings-view' },
                ],
            },
        ],
    },
];
