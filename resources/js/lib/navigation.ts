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

/** Two levels only, daily work first. "Add new" pages are reached from their list, not from here. */
export const menu: MenuItem[] = [
    { label: 'لوحة التحكم', icon: 'ri-dashboard-3-line', tone: 'dashboard', route: 'admin.dashboard' },
    {
        label: 'المحادثات',
        icon: 'ri-chat-3-line',
        tone: 'contact',
        children: [
            { label: 'صندوق المحادثات', route: 'admin.whatsapp-chats.inbox' },
            { label: 'المحادثات المحوّلة', route: 'admin.whatsapp-chats.index' },
            { label: 'العملاء المحتملون', route: 'admin.whatsapp-leads.index' },
            { label: 'سجل الرسائل', route: 'admin.whatsapp-messages.index', active: ['admin.whatsapp-messages.*'] },
            {
                label: 'إرسال رسالة',
                route: 'admin.evolution-api.send.text',
                active: ['admin.evolution-api.send.*', 'admin.evolution-api.messages.*'],
            },
        ],
    },
    {
        label: 'معلومات البوت',
        icon: 'ri-book-open-line',
        tone: 'blog',
        children: [
            { label: 'المستندات', route: 'admin.bot-knowledge.documents.index', active: ['admin.bot-knowledge.documents.*'] },
            {
                label: 'مصادر المعرفة',
                route: 'admin.bot-knowledge.sources.index',
                active: ['index', 'create', 'show', 'edit'].map((page) => `admin.bot-knowledge.sources.${page}`),
            },
            { label: 'حقائق تسويقية', route: 'admin.bot-knowledge.marketing-facts.index', active: ['admin.bot-knowledge.marketing-facts.*'] },
            { label: 'أجوبة معتمدة', route: 'admin.bot-knowledge.approved-answers.index', active: ['admin.bot-knowledge.approved-answers.*'] },
            { label: 'النطاقات', route: 'admin.bot-knowledge.domains.index', active: ['admin.bot-knowledge.domains.*'] },
            { label: 'المواضيع', route: 'admin.bot-knowledge.topics.index', active: ['admin.bot-knowledge.topics.*'] },
            { label: 'معاينة الاسترجاع', route: 'admin.bot-knowledge.sources.preview-form', active: ['admin.bot-knowledge.sources.preview*'] },
        ],
    },
    {
        label: 'أداء البوت',
        icon: 'ri-line-chart-line',
        tone: 'consultation',
        children: [
            { label: 'الإحصائيات', route: 'admin.whatsapp-stats.index' },
            { label: 'مراجعة الردود', route: 'admin.whatsapp-review.index' },
        ],
    },
    {
        label: 'إعدادات البوت',
        icon: 'ri-robot-2-line',
        tone: 'newsletter',
        children: [
            { label: 'الرد التلقائي', route: 'admin.whatsapp-settings.index', active: ['admin.whatsapp-settings.*'] },
            { label: 'مزودو الذكاء الاصطناعي', route: 'admin.ai.settings.index', active: ['admin.ai.settings.*'] },
            { label: 'النماذج', route: 'admin.ai.models.index', active: ['admin.ai.models.*'] },
        ],
    },
    {
        label: 'ربط واتساب',
        icon: 'ri-whatsapp-line',
        tone: 'contact',
        children: [
            { label: 'الأرقام', route: 'admin.evolution-api.instances.index', active: ['admin.evolution-api.instances.*'] },
            { label: 'إعدادات Evolution', route: 'admin.evolution-api.settings.index', active: ['admin.evolution-api.settings.*'] },
            { label: 'Webhook', route: 'admin.evolution-api.webhook.index', active: ['admin.evolution-api.webhook.*'] },
        ],
    },
    {
        label: 'المستخدمون',
        icon: 'ri-group-line',
        tone: 'users',
        children: [
            { label: 'قائمة المستخدمين', route: 'admin.users.index', active: ['admin.users.*'] },
            { label: 'الصلاحيات', route: 'admin.roles.index', active: ['admin.roles.*'] },
        ],
    },
    {
        label: 'الملفات والتخزين',
        icon: 'ri-hard-drive-2-line',
        tone: 'roles',
        children: [
            { label: 'الوسائط', route: 'admin.media.index', active: ['admin.media.index', 'admin.media.show'], permission: 'media-list' },
            { label: 'مراقبة الوسائط', route: 'admin.media-monitoring.index', active: ['admin.media-monitoring.*'], permission: 'media-monitoring-view' },
            { label: 'أماكن التخزين', route: 'admin.storage.index', active: ['admin.storage.index', 'admin.storage.create', 'admin.storage.edit'] },
            { label: 'ربط الأقراص', route: 'admin.storage-disk-mappings.index', active: ['admin.storage-disk-mappings.*'] },
            { label: 'نقل الملفات للسحابة', route: 'admin.storage-migration.index', active: ['admin.storage-migration.*'], permission: 'storage-migration-view' },
            { label: 'إحصائيات التخزين', route: 'admin.storage.analytics' },
            { label: 'إعدادات التخزين', route: 'admin.settings.storage.index', active: ['admin.settings.storage.*'], permission: 'storage-settings-view' },
        ],
    },
    {
        label: 'النسخ الاحتياطي',
        icon: 'ri-save-3-line',
        tone: 'dashboard',
        children: [
            { label: 'النسخ', route: 'admin.backups.index', active: ['admin.backups.index', 'admin.backups.show', 'admin.backups.create'] },
            { label: 'الجدولة', route: 'admin.backup-schedules.index', active: ['admin.backup-schedules.*'] },
            { label: 'إعدادات النسخ', route: 'admin.settings.backup.index', active: ['admin.settings.backup.*'], permission: 'backup-settings-view' },
        ],
    },
    {
        label: 'إعدادات النظام',
        icon: 'ri-settings-3-line',
        tone: 'settings',
        children: [
            { label: 'الموقع', route: 'admin.settings.site.index', active: ['admin.settings.site.*'] },
            { label: 'البريد', route: 'admin.settings.email.index', active: ['admin.settings.email.*'] },
        ],
    },
];
