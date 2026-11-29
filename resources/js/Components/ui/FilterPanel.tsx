import type { ReactNode } from 'react';
import type { Option } from '@/types';

interface Props {
    title: string;
    subtitle?: string;
    onReset: () => void;
    children: ReactNode;
}

/** Filter box above list tables; children are filter fields laid out in a row. */
export default function FilterPanel({ title, subtitle, onReset, children }: Props) {
    return (
        <div className="filter-panel">
            <div className="filter-panel__title">{title}</div>
            {subtitle && <div className="filter-panel__subtitle">{subtitle}</div>}
            <div className="row g-2 g-md-3 align-items-end">
                {children}
                <div className="col-lg-auto d-flex gap-2">
                    <button type="button" className="btn btn-light border" onClick={onReset} title="مسح الفلاتر">
                        <i className="ri-refresh-line" />
                    </button>
                </div>
            </div>
        </div>
    );
}

export function SearchFilter({ value, onChange, placeholder, col = 'col-lg-4' }: { value: string; onChange: (v: string) => void; placeholder?: string; col?: string }) {
    return (
        <div className={col}>
            <label className="form-label fs-12 text-muted mb-1">بحث</label>
            <div className="search-input-wrap">
                <i className="ri-search-line" />
                <input type="search" className="form-control" value={value} placeholder={placeholder} autoComplete="off" onChange={(e) => onChange(e.target.value)} />
            </div>
        </div>
    );
}

export function SelectFilter({ label, value, onChange, options, allLabel, col = 'col-lg-3' }: { label: string; value: string; onChange: (v: string) => void; options: Option[]; allLabel: string; col?: string }) {
    return (
        <div className={col}>
            <label className="form-label fs-12 text-muted mb-1">{label}</label>
            <select className="form-select" value={value} onChange={(e) => onChange(e.target.value)}>
                <option value="">{allLabel}</option>
                {options.map((o) => (
                    <option key={o.value} value={o.value}>
                        {o.label}
                    </option>
                ))}
            </select>
        </div>
    );
}
