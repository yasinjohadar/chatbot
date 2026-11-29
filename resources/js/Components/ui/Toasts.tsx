import Toast from 'react-bootstrap/Toast';
import { useCallback, useState } from 'react';

type ToastType = 'success' | 'error';

interface ToastItem {
    id: number;
    type: ToastType;
    message: string;
}

let nextId = 1;

/** Toast stack (`.admin-toast-container`, port of window.adminUiToast): `push(type, message)` + `container` to render. */
export function useToasts() {
    const [items, setItems] = useState<ToastItem[]>([]);

    const push = useCallback((type: ToastType, message: string) => {
        setItems((current) => [...current, { id: nextId++, type, message }]);
    }, []);

    const remove = (id: number) => setItems((current) => current.filter((t) => t.id !== id));

    const container = (
        <div className="admin-toast-container" id="adminToastContainer">
            {items.map((t) => (
                <Toast
                    key={t.id}
                    onClose={() => remove(t.id)}
                    autohide
                    delay={3500}
                    role="alert"
                    className={`align-items-center border-0 shadow ${t.type === 'success' ? 'text-bg-success' : 'text-bg-danger'}`}
                >
                    <div className="d-flex">
                        <div className="toast-body d-flex align-items-center gap-2">
                            <i className={`${t.type === 'success' ? 'ri-checkbox-circle-line' : 'ri-error-warning-line'} fs-18`} />
                            {t.message}
                        </div>
                        <button type="button" className="btn-close btn-close-white me-2 m-auto" aria-label="إغلاق" onClick={() => remove(t.id)} />
                    </div>
                </Toast>
            ))}
        </div>
    );

    return { push, container };
}
