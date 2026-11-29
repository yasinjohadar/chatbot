import PageHeader from '@/Components/ui/PageHeader';
import AppLink from '@/Components/ui/AppLink';

interface Chunk {
    id: number;
    source_name: string | null;
    page_title: string | null;
    page_url: string | null;
    content: string;
}

interface Props {
    question: string;
    chunks: Chunk[];
    formatted: string;
}

export default function Preview({ question, chunks, formatted }: Props) {
    return (
        <>
            <PageHeader
                title="نتيجة الاسترجاع"
                pageTitle="نتيجة المعاينة"
                breadcrumbs={[{ label: 'معاينة', to: 'admin.bot-knowledge.sources.preview-form' }, { label: 'النتيجة' }]}
                actions={
                    <AppLink to="admin.bot-knowledge.sources.preview-form" className="btn btn-light">
                        سؤال آخر
                    </AppLink>
                }
            />

            <div className="card custom-card mb-3">
                <div className="card-body">
                    <div className="text-muted mb-1">السؤال</div>
                    <div className="fw-bold">{question}</div>
                </div>
            </div>

            <div className="card custom-card mb-3">
                <div className="card-header fw-bold">المقاطع ({chunks.length})</div>
                <div className="card-body">
                    {chunks.length === 0 ? (
                        <p className="text-muted mb-0">لم يُعثر على مقاطع. تأكد من مزامنة مصادر نشطة ووجود مفتاح embeddings في إعدادات AI.</p>
                    ) : (
                        chunks.map((chunk) => (
                            <div key={chunk.id} className="border rounded p-3 mb-3">
                                <div className="small text-muted mb-1">
                                    {chunk.source_name}
                                    {chunk.page_title && <> — {chunk.page_title}</>}
                                    {chunk.page_url && (
                                        <>
                                            {' '}
                                            |{' '}
                                            <a href={chunk.page_url} target="_blank" rel="noopener">
                                                المصدر
                                            </a>
                                        </>
                                    )}
                                </div>
                                <div style={{ whiteSpace: 'pre-wrap' }}>{chunk.content}</div>
                            </div>
                        ))
                    )}
                </div>
            </div>

            {formatted && (
                <div className="card custom-card">
                    <div className="card-header fw-bold">ما سيُحقن في الـ Prompt</div>
                    <div className="card-body">
                        <pre className="mb-0" style={{ whiteSpace: 'pre-wrap' }}>
                            {formatted}
                        </pre>
                    </div>
                </div>
            )}
        </>
    );
}
