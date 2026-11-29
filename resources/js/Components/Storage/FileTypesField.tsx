const FILE_TYPES = [
    { value: 'image', label: 'صور' },
    { value: 'document', label: 'وثائق' },
    { value: 'video', label: 'فيديو' },
];

/** "أنواع الملفات المدعومة (اختياري)" checkbox row shared by storage configs and disk mappings. */
export default function FileTypesField({ value, onChange }: { value: string[]; onChange: (next: string[]) => void }) {
    const toggle = (type: string, checked: boolean) => onChange(checked ? [...value.filter((v) => v !== type), type] : value.filter((v) => v !== type));

    return (
        <div className="mb-3">
            <label className="form-label">أنواع الملفات المدعومة (اختياري)</label>
            <div className="row">
                {FILE_TYPES.map((type) => (
                    <div className="col-md-4" key={type.value}>
                        <div className="form-check">
                            <input
                                className="form-check-input"
                                type="checkbox"
                                name="file_types[]"
                                value={type.value}
                                id={`file_type_${type.value}`}
                                checked={value.includes(type.value)}
                                onChange={(e) => toggle(type.value, e.target.checked)}
                            />
                            <label className="form-check-label" htmlFor={`file_type_${type.value}`}>
                                {type.label}
                            </label>
                        </div>
                    </div>
                ))}
            </div>
        </div>
    );
}
