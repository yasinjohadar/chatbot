import { useEffect, useRef, useState } from 'react';
import { http } from '@/lib/http';
import { cx } from '@/lib/format';

export interface StudentOption {
    id: number;
    name: string;
    email: string;
    phone: string;
}

interface Props {
    id?: string;
    value: StudentOption | null;
    onChange: (student: StudentOption | null) => void;
    invalid?: boolean;
}

export const studentLabel = (s: StudentOption) => `${s.name} (${s.email || ''}) - ${s.phone || ''}`;

/**
 * Remote student search (replaces the select2 + jQuery widget of the Blade page):
 * min. 2 characters, 300 ms debounce, clearable, RTL, same Arabic messages.
 */
export default function StudentPicker({ id, value, onChange, invalid }: Props) {
    const [term, setTerm] = useState('');
    const [open, setOpen] = useState(false);
    const [loading, setLoading] = useState(false);
    const [results, setResults] = useState<StudentOption[]>([]);
    const wrapper = useRef<HTMLDivElement>(null);
    const cache = useRef(new Map<string, StudentOption[]>());

    useEffect(() => {
        const close = (e: MouseEvent) => !wrapper.current?.contains(e.target as Node) && setOpen(false);
        document.addEventListener('mousedown', close);
        return () => document.removeEventListener('mousedown', close);
    }, []);

    useEffect(() => {
        const q = term.trim();
        if (q.length < 2) {
            setResults([]);
            return;
        }
        const cached = cache.current.get(q);
        if (cached) {
            setResults(cached);
            return;
        }
        let cancelled = false;
        const timer = setTimeout(async () => {
            setLoading(true);
            try {
                const data = await http.get<StudentOption[]>(route('admin.whatsapp-messages.search-students', { search: q }));
                const list = Array.isArray(data) ? data : [];
                cache.current.set(q, list);
                if (!cancelled) setResults(list);
            } catch {
                if (!cancelled) setResults([]);
            } finally {
                if (!cancelled) setLoading(false);
            }
        }, 300);
        return () => {
            cancelled = true;
            clearTimeout(timer);
        };
    }, [term]);

    const select = (s: StudentOption) => {
        onChange(s);
        setTerm('');
        setOpen(false);
    };

    const q = term.trim();
    const message = q.length < 2 ? 'الرجاء إدخال حرفين أو أكثر' : loading ? 'جاري البحث...' : results.length === 0 ? 'لا توجد نتائج' : null;

    return (
        <div className="position-relative" ref={wrapper} dir="rtl">
            {value ? (
                <div className={cx('form-select d-flex align-items-center justify-content-between', invalid && 'is-invalid')} id={id}>
                    <span className="text-truncate">{studentLabel(value)}</span>
                    <button type="button" className="btn-close btn-sm ms-4" aria-label="إزالة" onClick={() => onChange(null)} style={{ fontSize: '.6rem' }} />
                </div>
            ) : (
                <input
                    type="text"
                    id={id}
                    className={cx('form-select', invalid && 'is-invalid')}
                    placeholder="ابحث عن طالب..."
                    autoComplete="off"
                    value={term}
                    onFocus={() => setOpen(true)}
                    onChange={(e) => {
                        setTerm(e.target.value);
                        setOpen(true);
                    }}
                />
            )}
            {open && !value && (
                <ul className="dropdown-menu show w-100 shadow-sm" style={{ maxHeight: 260, overflowY: 'auto' }}>
                    {message ? (
                        <li>
                            <span className="dropdown-item-text text-muted small">{message}</span>
                        </li>
                    ) : (
                        results.map((s) => (
                            <li key={s.id}>
                                <button type="button" className="dropdown-item" onClick={() => select(s)}>
                                    {studentLabel(s)}
                                </button>
                            </li>
                        ))
                    )}
                </ul>
            )}
        </div>
    );
}
