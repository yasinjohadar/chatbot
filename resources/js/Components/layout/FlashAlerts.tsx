import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

/** Session flash messages (success / error), shown once per response. */
export default function FlashAlerts() {
    const { flash } = usePage().props;
    const { component } = usePage();
    const [visible, setVisible] = useState(flash);

    useEffect(() => setVisible(flash), [flash]);

    const items = [
        { key: 'success' as const, cls: 'success', icon: 'ri-checkbox-circle-line' },
        { key: 'error' as const, cls: 'danger', icon: 'ri-error-warning-line' },
        { key: 'warning' as const, cls: 'warning', icon: 'ri-alert-line' },
        { key: 'info' as const, cls: 'info', icon: 'ri-information-line' },
    ].filter((i) => visible[i.key]);

    // Evolution pages render their own flash design (Components/WhatsApp/EvoLayout).
    if (component.startsWith('Evolution/')) return null;

    return items.map((i) => (
        <div key={i.key} className={`alert alert-${i.cls} alert-dismissible fade show border-0 shadow-sm`} role="alert">
            <i className={`${i.icon} me-2`} />
            {visible[i.key]}
            <button type="button" className="btn-close" aria-label="إغلاق" onClick={() => setVisible({ ...visible, [i.key]: null })} />
        </div>
    ));
}
