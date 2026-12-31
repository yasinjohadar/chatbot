import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import '../../css/auth.css';

interface Props {
    children: ReactNode;
}

/** Used by every guest page (login, password reset, ...): the form, beside a sample conversation on wide screens. */
export default function AuthLayout({ children }: Props) {
    const { flash } = usePage().props;

    return (
        <div className="auth-page">
            <main className="auth-main">
                <div className="auth-form">
                    {flash.status && (
                        <div className="alert alert-success mb-4" role="status">
                            {flash.status}
                        </div>
                    )}
                    {children}
                </div>
            </main>

            {/* Illustration only, so screen readers skip it. */}
            <aside className="auth-aside" aria-hidden="true">
                <h2>يردّ المساعد على رسائل واتساب، ويحوّل إليك ما يحتاج إلى موظف.</h2>
                <ul className="auth-chat">
                    <li className="from-customer">مرحباً، هل يمكنني تغيير موعدي إلى يوم الخميس؟</li>
                    <li className="from-bot">أهلاً بك! نعم، يمكن تغيير الموعد قبل 24 ساعة على الأقل. هل يناسبك الخميس صباحاً؟</li>
                    <li className="from-customer">نعم، لكن أفضّل التحدث مع موظف.</li>
                    <li className="handover">
                        <i className="ri-user-shared-line me-1" /> حُوّلت المحادثة إلى موظف
                    </li>
                </ul>
            </aside>
        </div>
    );
}

export function AuthHeading({ title, subtitle, icon = 'ri-shield-user-line' }: { title: string; subtitle?: string; icon?: string }) {
    return (
        <div className="auth-heading">
            <Head title={title} />
            <i className={icon} aria-hidden="true" />
            <h1>{title}</h1>
            {subtitle && <p>{subtitle}</p>}
        </div>
    );
}
