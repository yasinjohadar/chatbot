import PageHeader from '@/Components/ui/PageHeader';
import { postAction } from '@/Components/BotKnowledge/Fields';

interface Props {
    source: {
        id: number;
        name: string;
        type_label: string;
        sync_status: string;
        pages_count: number;
        last_error: string | null;
    };
    chunksCount: number;
    pages: { id: number; title: string | null; url: string | null; length: number; status: string }[];
}

function InfoCard({ label, value }: { label: string; value: string | number }) {
    return (
        <div className="col-md-3">
            <div className="card custom-card">
                <div className="card-body">
                    <div className="text-muted">{label}</div>
                    <div className="fw-bold">{value}</div>
                </div>
            </div>
        </div>
    );
}

export default function Show({ source, chunksCount, pages }: Props) {
    return (
        <>
            <PageHeader
                title={source.name}
                breadcrumbs={[{ label: 'مصادر المعرفة', to: 'admin.bot-knowledge.sources.index' }, { label: source.name }]}
                actions={
                    <>
                        <button type="button" className="btn btn-primary btn-wave" onClick={() => postAction(route('admin.bot-knowledge.sources.sync', source.id))}>
                            <i className="ri-refresh-line me-1" /> مزامنة
                        </button>{' '}
                        <button type="button" className="btn btn-outline-secondary btn-wave" onClick={() => postAction(route('admin.bot-knowledge.sources.sync-now', source.id))}>
                            مزامنة فورية (بدون طابور)
                        </button>
                    </>
                }
            />

            <div className="row g-3 mb-3">
                <InfoCard label="النوع" value={source.type_label} />
                <InfoCard label="الحالة" value={source.sync_status} />
                <InfoCard label="الصفحات" value={source.pages_count} />
                <InfoCard label="القطع" value={chunksCount} />
            </div>

            {source.last_error && <div className="alert alert-danger">{source.last_error}</div>}

            <div className="card custom-card">
                <div className="card-header fw-bold">الصفحات المستخرجة (آخر 50)</div>
                <div className="card-body p-0">
                    <div className="table-responsive">
                        <table className="table mb-0">
                            <thead>
                                <tr>
                                    <th>العنوان</th>
                                    <th>الرابط</th>
                                    <th>الحروف</th>
                                    <th>الحالة</th>
                                </tr>
                            </thead>
                            <tbody>
                                {pages.length === 0 ? (
                                    <tr>
                                        <td colSpan={4} className="text-center text-muted py-4">
                                            لا صفحات بعد — نفّذ المزامنة
                                        </td>
                                    </tr>
                                ) : (
                                    pages.map((page) => (
                                        <tr key={page.id}>
                                            <td>{page.title || '—'}</td>
                                            <td className="small text-truncate" style={{ maxWidth: 360 }}>
                                                {page.url || '—'}
                                            </td>
                                            <td>{page.length}</td>
                                            <td>{page.status}</td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </>
    );
}
