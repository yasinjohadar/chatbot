import { cx, initial } from '@/lib/format';

/** Round avatar: photo if present, otherwise the first letter of the name. */
export default function Avatar({ name, src, alt = false, className }: { name: string; src?: string | null; alt?: boolean; className?: string }) {
    return src ? (
        <img src={src} className={cx('row-avatar row-avatar--img', className)} alt="" />
    ) : (
        <span className={cx('row-avatar', alt && 'row-avatar--alt', className)}>{initial(name)}</span>
    );
}
