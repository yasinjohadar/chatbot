import Modal from 'react-bootstrap/Modal';
import type { ReactNode } from 'react';

export type Variant = 'danger' | 'warning' | 'info' | 'success' | 'primary';

const ICONS: Record<Variant, string> = {
    danger: 'ri-delete-bin-7-line',
    warning: 'ri-alert-line',
    info: 'ri-information-line',
    success: 'ri-checkbox-circle-line',
    primary: 'ri-shield-check-line',
};

interface Props {
    show: boolean;
    onHide: () => void;
    onConfirm: () => void;
    title: string;
    message?: ReactNode;
    subject?: ReactNode;
    subjectMeta?: ReactNode;
    variant?: Variant;
    icon?: string;
    avatar?: string | null;
    avatarInitial?: string;
    confirmText?: string;
    processing?: boolean;
    children?: ReactNode;
}

/** Unified confirmation dialog (replaces <x-admin.confirm-modal>). */
export default function ConfirmModal({
    show,
    onHide,
    onConfirm,
    title,
    message,
    subject,
    subjectMeta,
    variant = 'danger',
    icon,
    avatar,
    avatarInitial,
    confirmText = 'تأكيد',
    processing = false,
    children,
}: Props) {
    const iconClass = icon ?? ICONS[variant];
    const hasAvatar = !!(avatar || avatarInitial);

    return (
        <Modal show={show} onHide={onHide} centered className={`modal-user-action modal-confirm modal-confirm--${variant}`}>
            <div className="modal-confirm__accent" aria-hidden="true" />
            <Modal.Header closeButton closeLabel="إغلاق">
                <Modal.Title className="visually-hidden">{title}</Modal.Title>
            </Modal.Header>
            <Modal.Body className="text-center">
                {hasAvatar ? (
                    <div className="modal-confirm__avatar-wrap">
                        {avatar ? <img src={avatar} alt="" className="modal-confirm__avatar modal-confirm__avatar--img" /> : <span className="modal-confirm__avatar">{avatarInitial}</span>}
                        <span className={`modal-confirm__avatar-badge modal-confirm__avatar-badge--${variant}`}>
                            <i className={iconClass} />
                        </span>
                    </div>
                ) : (
                    <div className={`action-modal-icon action-modal-icon--${variant}`} aria-hidden="true">
                        <i className={iconClass} />
                    </div>
                )}
                <h4 className={`modal-confirm__title mb-2 fw-bold text-${variant}`}>{title}</h4>
                {subject && <p className="action-modal-user mb-1">{subject}</p>}
                {subjectMeta && <p className="modal-confirm__meta mb-3">{subjectMeta}</p>}
                {message && <p className="modal-confirm__message mb-0">{message}</p>}
                {children && <div className="modal-confirm__extra mt-4">{children}</div>}
            </Modal.Body>
            <Modal.Footer className="justify-content-center flex-wrap">
                <button type="button" className="btn btn-light border btn-lg px-4" onClick={onHide}>
                    <i className="ri-close-line me-1" /> إلغاء
                </button>
                <button type="button" className={`btn btn-${variant} btn-lg px-4 modal-confirm__submit`} onClick={onConfirm} disabled={processing}>
                    {processing ? <span className="spinner-border spinner-border-sm me-1" /> : <i className={`${iconClass} me-1`} />} {confirmText}
                </button>
            </Modal.Footer>
        </Modal>
    );
}
