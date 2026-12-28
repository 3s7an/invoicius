import { todayYMD, ymdToDate } from './helpers';
import type { InvoiceResource, InvoiceStatusCodeValue } from '@/types';

export type InvoiceFilter = 'all' | InvoiceStatusCodeValue;

export const INVOICE_FILTERS: InvoiceFilter[] = ['all', 'sent', 'overdue', 'paid', 'draft'];

/** All that is needed to tell the status; the dashboard sends only this part of an invoice. */
export type InvoiceStatusInfo = Pick<InvoiceResource, 'due_date'> & { invoice_status: { code: string } | null };

export function isPastDue(invoice: Pick<InvoiceResource, 'due_date'>): boolean {
    return !!invoice.due_date && invoice.due_date < todayYMD();
}

/** Days past the due date; 0 for paid invoices, drafts and invoices that are not late. */
export function daysLate(invoice: InvoiceStatusInfo): number {
    const code = invoice.invoice_status?.code;
    const due = ymdToDate(invoice.due_date);
    const today = ymdToDate(todayYMD());
    if (code === 'paid' || code === 'draft' || !due || !today) return 0;

    return Math.max(0, Math.round((today.getTime() - due.getTime()) / 864e5));
}

/**
 * The group an invoice belongs to. Same rule as the dashboard: a sent invoice past its due date
 * counts as overdue even before the nightly job marks it.
 */
export function invoiceGroup(invoice: InvoiceStatusInfo): InvoiceStatusCodeValue {
    const code = invoice.invoice_status?.code;
    if (code === 'paid' || code === 'draft') return code;

    return daysLate(invoice) > 0 ? 'overdue' : 'sent';
}

function normalize(value: string): string {
    return value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
}

/** Case and diacritics insensitive search. */
export function matchesSearch(query: string, values: (string | null | undefined)[]): boolean {
    const needle = normalize(query.trim());

    return needle === '' || values.some((value) => normalize(value ?? '').includes(needle));
}
