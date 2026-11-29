/**
 * Minimal JSON client for endpoints that are not page visits (polling, "test connection",
 * progress, ...). Page navigation and form submits must use Inertia (router / useForm).
 */

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

export class HttpError extends Error {
    constructor(
        public status: number,
        public data: unknown,
    ) {
        super(typeof data === 'object' && data && 'message' in data ? String((data as { message: unknown }).message) : `HTTP ${status}`);
    }
}

async function request<T>(method: string, url: string, body?: unknown): Promise<T> {
    const isForm = body instanceof FormData;
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
            ...(body && !isForm ? { 'Content-Type': 'application/json' } : {}),
        },
        body: body === undefined ? undefined : isForm ? body : JSON.stringify(body),
    });
    const data = response.headers.get('content-type')?.includes('application/json') ? await response.json() : await response.text();
    if (!response.ok) throw new HttpError(response.status, data);
    return data as T;
}

export const http = {
    get: <T = unknown>(url: string) => request<T>('GET', url),
    post: <T = unknown>(url: string, body?: unknown) => request<T>('POST', url, body ?? {}),
    put: <T = unknown>(url: string, body?: unknown) => request<T>('PUT', url, body ?? {}),
    patch: <T = unknown>(url: string, body?: unknown) => request<T>('PATCH', url, body ?? {}),
    delete: <T = unknown>(url: string, body?: unknown) => request<T>('DELETE', url, body),
};
