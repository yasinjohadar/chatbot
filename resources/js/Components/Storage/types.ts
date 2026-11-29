/** Shapes shared by the storage / media pages. */

export interface MediaConversionRow {
    id: number;
    media_id: number;
    type: string;
    status: string;
    attempts: number;
    error: string | null;
    created_at: string | null;
    can_retry: boolean;
}
