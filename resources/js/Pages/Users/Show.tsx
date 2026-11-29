import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';
import Avatar from '@/Components/ui/Avatar';
import { FormCard } from '@/Components/ui/Cards';
import { BackButton } from '@/Components/ui/Form';

interface Props {
    user: {
        id: number;
        name: string;
        username: string | null;
        email: string;
        phone: string | null;
        status: string;
        is_active: boolean;
        photo_url: string | null;
        roles: string[];
        permissions: string[];
        created_at: string | null;
        last_login_at: string | null;
        last_login_ip: string | null;
    };
}

const STATUS: Record<string, string> = { active: 'نشط', inactive: 'غير نشط', banned: 'محظور' };

export default function Show({ user }: Props) {
    const rows: [string, React.ReactNode][] = [
        ['البريد الإلكتروني', <span dir="ltr">{user.email}</span>],
        ['اسم المستخدم', user.username ? `@${user.username}` : '—'],
        ['الهاتف', user.phone ? <span dir="ltr">{user.phone}</span> : '—'],
        ['الحالة', STATUS[user.status] ?? user.status],
        ['التفعيل', user.is_active ? 'مفعل' : 'غير مفعل'],
        ['تاريخ الإنشاء', user.created_at ?? '—'],
        ['آخر تسجيل دخول', user.last_login_at ?? '—'],
        ['آخر IP', user.last_login_ip ?? '—'],
    ];

    return (
        <>
            <PageHeader
                title={user.name}
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'المستخدمون', to: 'admin.users.index' }, { label: user.name }]}
                actions={
                    <div className="d-flex gap-2">
                        <AppLink to="admin.users.edit" params={user.id} className="btn btn-primary">
                            <i className="ri-pencil-line me-1" /> تعديل
                        </AppLink>
                        <BackButton to="admin.users.index" />
                    </div>
                }
            />

            <div className="row g-4">
                <div className="col-lg-4">
                    <FormCard>
                        <div className="text-center">
                            <Avatar name={user.name} src={user.photo_url} className="mb-3" />
                            <h5 className="fw-bold mb-1">{user.name}</h5>
                            <div className="d-flex flex-wrap justify-content-center gap-1">
                                {user.roles.map((r) => (
                                    <span key={r} className="badge-soft badge-soft-primary">
                                        {r}
                                    </span>
                                ))}
                            </div>
                        </div>
                    </FormCard>
                </div>
                <div className="col-lg-8">
                    <FormCard title="بيانات الحساب" icon="ri-user-line">
                        <table className="table mb-0">
                            <tbody>
                                {rows.map(([label, value]) => (
                                    <tr key={label}>
                                        <th className="text-muted fw-medium" style={{ width: 180 }}>
                                            {label}
                                        </th>
                                        <td>{value}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </FormCard>
                    <FormCard title={`الصلاحيات (${user.permissions.length})`} icon="ri-lock-line">
                        <div className="d-flex flex-wrap gap-1">
                            {user.permissions.length ? user.permissions.map((p) => <span key={p} className="badge-soft badge-soft-info">{p}</span>) : <span className="text-muted">لا توجد صلاحيات</span>}
                        </div>
                    </FormCard>
                </div>
            </div>
        </>
    );
}
