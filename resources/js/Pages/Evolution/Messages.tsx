import { Pagination } from '@/Components/ui/DataTable';
import EvoLayout from '@/Components/WhatsApp/EvoLayout';
import type { Paginated } from '@/types';

interface MessageRow {
    id: number;
    direction: string;
    wa_id: string | null;
    type: string;
    status: string;
    created_at: string | null;
}

export default function Messages({ messages }: { messages: Paginated<MessageRow> }) {
    return (
        <EvoLayout pageTitle="سجل الرسائل" title="سجل الرسائل" subtitle="رسائل المنصة الواردة والصادرة" breadcrumb="سجل الرسائل">
            <div className="card custom-card border-0 shadow-sm">
                <div className="card-header bg-transparent">
                    <div className="card-title mb-0">
                        <i className="ri-mail-line me-2 text-success" />
                        سجل الرسائل
                    </div>
                </div>
                <div className="card-body p-0">
                    <div className="table-responsive">
                        <table className="table table-hover align-middle mb-0">
                            <thead className="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>الاتجاه</th>
                                    <th>جهة الاتصال</th>
                                    <th>النوع</th>
                                    <th>الحالة</th>
                                    <th>التاريخ</th>
                                </tr>
                            </thead>
                            <tbody>
                                {messages.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} className="text-center text-muted py-5">
                                            لا رسائل بعد
                                        </td>
                                    </tr>
                                ) : (
                                    messages.data.map((msg) => {
                                        const inbound = msg.direction === 'inbound';
                                        return (
                                            <tr key={msg.id}>
                                                <td>{msg.id}</td>
                                                <td>
                                                    <span className={`badge bg-${inbound ? 'info' : 'success'}-transparent text-${inbound ? 'info' : 'success'}`}>{inbound ? 'وارد' : 'صادر'}</span>
                                                </td>
                                                <td>
                                                    <code className="small">{msg.wa_id ?? '—'}</code>
                                                </td>
                                                <td>{msg.type}</td>
                                                <td>
                                                    <span className="badge bg-light text-dark border">{msg.status}</span>
                                                </td>
                                                <td className="small text-muted">{msg.created_at}</td>
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                        </table>
                    </div>
                    {messages.last_page > 1 && (
                        <div className="p-3 border-top">
                            <Pagination links={messages.links} />
                        </div>
                    )}
                </div>
            </div>
        </EvoLayout>
    );
}
