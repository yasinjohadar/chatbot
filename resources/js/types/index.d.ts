export interface AuthUser {
    id: number;
    name: string;
    email: string;
    username?: string | null;
    photo_url?: string | null;
}

export interface SharedProps {
    appName: string;
    auth: { user: AuthUser | null; permissions: string[] };
    /** WhatsApp conversations waiting for a staff member (header bell). */
    awaitingHuman: number;
    flash: { success?: string | null; error?: string | null; info?: string | null; warning?: string | null; status?: string | null };
    errors: Record<string, string>;
    [key: string]: unknown;
}

export type PageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & SharedProps;

/** Laravel LengthAwarePaginator serialized to JSON. */
export interface Paginated<T> {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    per_page: number;
}

export interface Option {
    value: string | number;
    label: string;
}
