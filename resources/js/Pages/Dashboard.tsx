import { Head } from '@inertiajs/react';
import { ShortcutCard, StatCard } from '@/Components/ui/Cards';
import { useAuth } from '@/hooks/useAuth';
import { formatNumber } from '@/lib/format';

interface Shortcut {
    title: string;
    description: string;
    route: string;
    icon: string;
    icon_color?: string;
}

interface Props {
    roleLabel: string;
    stats: { users_total: number; users_online: number };
    shortcuts: Shortcut[];
}

export default function Dashboard({ roleLabel, stats, shortcuts }: Props) {
    const { user } = useAuth();

    return (
        <>
            <Head title="لوحة التحكم" />
            <div className="dashboard-welcome mb-4">
                <h4 className="dashboard-welcome__title mb-1">مرحباً {user?.name}، أهلاً بعودتك!</h4>
                <p className="dashboard-welcome__subtitle mb-0">أنت مسجل الدخول كـ {roleLabel}</p>
            </div>

            <div className="row g-3 mb-4">
                <StatCard icon="ri-group-line" label="إجمالي المستخدمين" value={stats.users_total} hint={`${formatNumber(stats.users_online)} متصل الآن`} />
            </div>

            <div className="shortcut-section">
                <div className="shortcut-section__header mb-3">
                    <h5 className="shortcut-section__title mb-1">
                        <i className="ri-flashlight-line text-warning" /> اختصارات سريعة
                    </h5>
                    <p className="shortcut-section__subtitle mb-0">انتقل مباشرة إلى أقسام الإدارة</p>
                </div>
                <div className="row g-3 shortcut-grid">
                    {shortcuts.map((s) => (
                        <ShortcutCard key={s.route} to={s.route} title={s.title} description={s.description} icon={s.icon} iconColor={s.icon_color} />
                    ))}
                </div>
            </div>
        </>
    );
}
