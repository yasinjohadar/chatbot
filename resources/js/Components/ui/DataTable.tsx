import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import type { Paginated } from '@/types';
import { formatNumber } from '@/lib/format';

export interface Column<T> {
    header: ReactNode;
    render: (row: T, index: number) => ReactNode;
    minWidth?: number;
    width?: number;
    className?: string;
}

interface Props<T> {
    title: string;
    rows: Paginated<T> | T[];
    columns: Column<T>[];
    rowKey: (row: T) => string | number;
    empty?: ReactNode;
    /** Show a leading "#" column numbered across pages. */
    numbered?: boolean;
    headerActions?: ReactNode;
}

/** Card + table + pagination used by every admin list page. */
export default function DataTable<T>({ title, rows, columns, rowKey, empty, numbered = true, headerActions }: Props<T>) {
    const paginated = !Array.isArray(rows);
    const data = paginated ? rows.data : rows;
    const total = paginated ? rows.total : rows.length;
    const offset = paginated ? (rows.from ?? 1) : 1;
    const colSpan = columns.length + (numbered ? 1 : 0);

    return (
        <div className="card custom-card data-table-card">
            <div className="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div className="d-flex align-items-center gap-2">
                    <span className="fw-bold fs-16">{title}</span>
                    <span className="table-count-badge">{formatNumber(total)}</span>
                </div>
                {headerActions}
            </div>
            <div className="card-body p-0">
                <div className="table-responsive">
                    <table className="table data-table mb-0">
                        <thead>
                            <tr>
                                {numbered && <th style={{ width: 50 }}>#</th>}
                                {columns.map((col, i) => (
                                    <th key={i} style={{ minWidth: col.minWidth, width: col.width }}>
                                        {col.header}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {data.length === 0 ? (
                                <tr>
                                    <td colSpan={colSpan}>{empty}</td>
                                </tr>
                            ) : (
                                data.map((row, i) => (
                                    <tr key={rowKey(row)}>
                                        {numbered && <td className="text-muted fw-medium">{offset + i}</td>}
                                        {columns.map((col, c) => (
                                            <td key={c} className={col.className}>
                                                {col.render(row, i)}
                                            </td>
                                        ))}
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
                {paginated && rows.last_page > 1 && (
                    <div className="card-footer border-top bg-transparent py-3">
                        <Pagination links={rows.links} />
                    </div>
                )}
            </div>
        </div>
    );
}

export function Pagination({ links }: { links: Paginated<unknown>['links'] }) {
    return (
        <nav>
            <ul className="pagination justify-content-center flex-wrap mb-0">
                {links.map((link, i) => {
                    const label =
                        i === 0 ? <i className="ri-arrow-right-s-line" /> : i === links.length - 1 ? <i className="ri-arrow-left-s-line" /> : link.label;

                    return (
                        <li key={i} className={`page-item${link.active ? ' active' : ''}${link.url ? '' : ' disabled'}`}>
                            {link.url ? (
                                <Link href={link.url} className="page-link" preserveScroll preserveState>
                                    {label}
                                </Link>
                            ) : (
                                <span className="page-link">{label}</span>
                            )}
                        </li>
                    );
                })}
            </ul>
        </nav>
    );
}
