const numberFormatter = new Intl.NumberFormat('en-US');

export const formatNumber = (value: number | null | undefined) => numberFormatter.format(value ?? 0);

export const initial = (text?: string | null, fallback = 'U') =>
    (text?.trim().charAt(0) || fallback).toUpperCase();

export function cx(...classes: (string | false | null | undefined)[]) {
    return classes.filter(Boolean).join(' ');
}
