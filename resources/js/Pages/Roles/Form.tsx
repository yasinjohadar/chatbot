import { useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import Accordion from 'react-bootstrap/Accordion';
import PageHeader from '@/Components/ui/PageHeader';
import { FormCard } from '@/Components/ui/Cards';
import { BackButton, FormActions, TextField } from '@/Components/ui/Form';

type Groups = Record<string, { label: string; permissions: Record<string, string> }>;

interface Props {
    groups: Groups;
    role?: { id: number; name: string; permissions: string[] };
}

export default function Form({ groups, role }: Props) {
    const editing = !!role;
    const form = useForm({ name: role?.name ?? '', permissions: role?.permissions ?? ([] as string[]) });
    const [search, setSearch] = useState('');

    const selected = useMemo(() => new Set(form.data.permissions), [form.data.permissions]);
    const all = useMemo(() => Object.values(groups).flatMap((g) => Object.keys(g.permissions)), [groups]);

    // Groups/permissions matching the search box.
    const visible = useMemo(() => {
        const q = search.trim().toLowerCase();
        return Object.entries(groups)
            .map(([key, g]) => [key, g.label, Object.entries(g.permissions).filter(([name, label]) => !q || `${name} ${label}`.toLowerCase().includes(q))] as const)
            .filter(([, , perms]) => perms.length > 0);
    }, [groups, search]);

    const setMany = (names: string[], on: boolean) => {
        const next = new Set(selected);
        names.forEach((n) => (on ? next.add(n) : next.delete(n)));
        form.setData('permissions', [...next]);
    };
    const visibleNames = visible.flatMap(([, , perms]) => perms.map(([n]) => n));

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (editing) form.put(route('admin.roles.update', role.id));
        else form.post(route('admin.roles.store'));
    };

    const title = editing ? 'تعديل الدور' : 'إنشاء دور جديد';

    return (
        <>
            <PageHeader
                title={title}
                subtitle={editing ? <span className="badge bg-primary-transparent text-primary fw-semibold">{role.name}</span> : 'أضف دوراً جديداً وحدّد صلاحياته'}
                breadcrumbs={[{ label: 'لوحة التحكم', to: 'admin.dashboard' }, { label: 'الأدوار', to: 'admin.roles.index' }, { label: title }]}
                actions={<BackButton to="admin.roles.index" label="رجوع للقائمة" />}
            />

            <form onSubmit={submit}>
                <FormCard title="بيانات الدور" icon="ri-shield-user-line">
                    <div className="row">
                        <TextField form={form} name="name" label="اسم الدور" placeholder="مثال: مشرف عام" required col="col-md-6 col-lg-5" />
                    </div>
                </FormCard>

                <FormCard>
                    <div className="permissions-form mb-0">
                        <div className="permissions-panel">
                            <div className="perm-toolbar">
                                <div>
                                    <label className="form-label fw-bold mb-1 fs-15">
                                        <i className="ri-lock-unlock-line me-1 text-primary" /> الصلاحيات
                                    </label>
                                    <div className="text-muted fs-12">حدّد الصلاحيات الممنوحة لهذا الدور</div>
                                </div>
                                <div className="d-flex flex-wrap align-items-center gap-2">
                                    <span className="perm-counter">
                                        {selected.size} / {all.length}
                                    </span>
                                    <button type="button" className="btn btn-sm btn-outline-primary perm-action-btn" onClick={() => setMany(visibleNames, true)}>
                                        <i className="ri-checkbox-multiple-line me-1" /> تحديد الكل
                                    </button>
                                    <button type="button" className="btn btn-sm btn-outline-secondary perm-action-btn" onClick={() => setMany(visibleNames, false)}>
                                        <i className="ri-close-circle-line me-1" /> إلغاء الكل
                                    </button>
                                </div>
                            </div>

                            <div className="mb-3 perm-search-wrap">
                                <i className="ri-search-line" />
                                <input type="search" className="form-control" placeholder="بحث في الصلاحيات..." value={search} onChange={(e) => setSearch(e.target.value)} />
                            </div>

                            {form.errors.permissions && <div className="text-danger small mb-2">{form.errors.permissions}</div>}

                            <Accordion defaultActiveKey={visible[0]?.[0]} alwaysOpen className="permission-accordion">
                                {visible.map(([key, label, perms]) => {
                                    const names = perms.map(([n]) => n);
                                    const allOn = names.every((n) => selected.has(n));

                                    return (
                                        <Accordion.Item eventKey={key} key={key} className="permission-group">
                                            <Accordion.Header>
                                                <i className="ri-folder-shield-line me-2 opacity-75" />
                                                <span className="fw-semibold">{label}</span>
                                                <span className="badge bg-primary-transparent text-primary ms-2">{perms.length}</span>
                                            </Accordion.Header>
                                            <Accordion.Body className="pt-2">
                                                <div className="form-check group-toggle-row mb-0">
                                                    <input className="form-check-input" type="checkbox" id={`toggle-${key}`} checked={allOn} onChange={() => setMany(names, !allOn)} />
                                                    <label className="form-check-label fw-semibold" htmlFor={`toggle-${key}`}>
                                                        تحديد كل صلاحيات «{label}»
                                                    </label>
                                                </div>
                                                <div className="row g-2">
                                                    {perms.map(([name, permLabel]) => (
                                                        <div className="col-md-6 col-lg-4" key={name}>
                                                            <div className="form-check permission-check-card p-2">
                                                                <input className="form-check-input" type="checkbox" id={`perm-${name}`} checked={selected.has(name)} onChange={(e) => setMany([name], e.target.checked)} />
                                                                <label className="form-check-label w-100" htmlFor={`perm-${name}`}>
                                                                    <span className="d-block fw-medium fs-13">{permLabel}</span>
                                                                    <small>{name}</small>
                                                                </label>
                                                            </div>
                                                        </div>
                                                    ))}
                                                </div>
                                            </Accordion.Body>
                                        </Accordion.Item>
                                    );
                                })}
                            </Accordion>
                        </div>
                    </div>
                </FormCard>

                <FormActions cancelTo="admin.roles.index" processing={form.processing} label="حفظ الدور" />
            </form>
        </>
    );
}
