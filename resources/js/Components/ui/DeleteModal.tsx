import Modal from 'react-bootstrap/Modal';
import type { ReactNode } from 'react';

interface Props {
    show: boolean;
    onHide: () => void;
    onConfirm: () => void;
    /** Visually-hidden modal title. */
    srTitle: string;
    title: string;
    subject?: ReactNode;
    subjectClassName?: string;
    message?: string;
    processing?: boolean;
}

/** The page-level `modal-user-action` delete dialog (storage, media, AI models, email settings). */
export default function DeleteModal({ show, onHide, onConfirm, srTitle, title, subject, subjectClassName = '', message = 'لا يمكن التراجع عن هذا الإجراء.', processing = false }: Props) {
    return (
        <Modal show={show} onHide={onHide} centered className="modal-user-action">
            <Modal.Header>
                <Modal.Title as="h5" className="visually-hidden">
                    {srTitle}
                </Modal.Title>
                <button type="button" className="btn-close ms-auto" aria-label="إغلاق" onClick={onHide} />
            </Modal.Header>
            <Modal.Body className="text-center">
                <div className="action-modal-icon action-modal-icon--danger" aria-hidden="true">
                    <i className="ri-delete-bin-7-line" />
                </div>
                <h4 className="mb-2 fw-bold text-danger">{title}</h4>
                <p className={`action-modal-user mb-2 ${subjectClassName}`.trim()}>{subject}</p>
                <p className="text-muted mb-0 px-md-4">{message}</p>
            </Modal.Body>
            <Modal.Footer className="justify-content-center flex-wrap">
                <button type="button" className="btn btn-light btn-lg px-4" onClick={onHide}>
                    <i className="ri-close-line me-1" /> إلغاء
                </button>
                <button type="button" className="btn btn-danger btn-lg px-4" onClick={onConfirm} disabled={processing}>
                    {processing ? <span className="spinner-border spinner-border-sm me-1" /> : <i className="ri-delete-bin-line me-1" />} نعم، احذف
                </button>
            </Modal.Footer>
        </Modal>
    );
}
