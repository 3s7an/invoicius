import type { AutomatizationTypeValue, InvoiceStatusCodeValue } from '@/types';

/**
 * Sample data for the public landing page mock-ups.
 * Nothing here comes from the database — it only illustrates the product.
 * The supplier is the same as on the PDF previews in public/images/invoice-designs.
 */

export type DemoItemKey = 'logo' | 'web' | 'hosting' | 'brochure';

export interface DemoInvoiceItem {
    key: DemoItemKey
    quantity: number
    unit: 'pcs' | 'months'
    unitPrice: number
    vatRate: number
}

export interface DemoInvoice {
    number: string
    issuedAt: Date
    dueAt: Date
    customer: { name: string; companyId: string }
    items: DemoInvoiceItem[]
}

export const DEMO_SUPPLIER = {
    name: 'Studio Kováč',
    companyId: '12345678',
    iban: 'SK31 1200 0000 1987 4263 7541',
};

/** The receipt in the hero. */
export const DEMO_INVOICE: DemoInvoice = {
    number: '20261214',
    issuedAt: new Date(2026, 11, 14),
    dueAt: new Date(2026, 11, 28),
    customer: { name: 'Kovomont a.s.', companyId: '36511200' },
    items: [
        { key: 'logo', quantity: 1, unit: 'pcs', unitPrice: 450, vatRate: 23 },
        { key: 'web', quantity: 1, unit: 'pcs', unitPrice: 1200, vatRate: 23 },
        { key: 'hosting', quantity: 12, unit: 'months', unitPrice: 8, vatRate: 23 },
    ],
};

/** The form and its PDF, with two VAT rates. */
export const DEMO_MIXED_INVOICE: DemoInvoice = {
    number: '20261215',
    issuedAt: new Date(2026, 11, 15),
    dueAt: new Date(2026, 11, 29),
    customer: { name: 'Studio Nord', companyId: '47902118' },
    items: [
        { key: 'logo', quantity: 1, unit: 'pcs', unitPrice: 450, vatRate: 23 },
        { key: 'brochure', quantity: 1, unit: 'pcs', unitPrice: 320, vatRate: 5 },
    ],
};

export interface DemoListedInvoice {
    number: string
    client: string
    issuedAt: Date
    dueAt: Date
    status: InvoiceStatusCodeValue
    amount: number
}

export const DEMO_INVOICES: DemoListedInvoice[] = [
    { number: '20261226', client: 'Kovomont a.s.', issuedAt: new Date(2026, 11, 26), dueAt: new Date(2027, 0, 9), status: 'draft', amount: 1537.5 },
    { number: '20261223', client: 'Pekáreň Zrnko', issuedAt: new Date(2026, 11, 23), dueAt: new Date(2027, 0, 6), status: 'sent', amount: 246 },
    { number: '20261217', client: 'Aurora s.r.o.', issuedAt: new Date(2026, 11, 17), dueAt: new Date(2026, 11, 31), status: 'paid', amount: 1845 },
    { number: '20261202', client: 'Bistro Lipa', issuedAt: new Date(2026, 11, 2), dueAt: new Date(2026, 11, 16), status: 'overdue', amount: 738 },
    { number: '20261127', client: 'Studio Nord', issuedAt: new Date(2026, 10, 27), dueAt: new Date(2026, 11, 11), status: 'overdue', amount: 492 },
];

export const DEMO_SUMMARY = { paid: 10291, awaiting: 1783.5, overdue: 1230, overdueCount: 2 };

export const DEMO_CLIENTS = [
    { name: 'Aurora s.r.o.', invoices: 4, turnover: 5535 },
    { name: 'Kovomont a.s.', invoices: 5, turnover: 4612.5 },
    { name: 'Studio Nord', invoices: 3, turnover: 1476 },
    { name: 'Bistro Lipa', invoices: 2, turnover: 1107 },
    { name: 'Pekáreň Zrnko', invoices: 2, turnover: 574 },
];

export const DEMO_HELPERS: AutomatizationTypeValue[] = ['invoice_auto_gen', 'invoice_report', 'invoice_due_reminder'];
export const DEMO_NEXT_RUN = new Date(2027, 0, 1);

export function invoiceTotals(items: DemoInvoiceItem[]) {
    const vatByRate = new Map<number, number>();
    let base = 0;

    for (const { quantity, unitPrice, vatRate } of items) {
        const net = quantity * unitPrice;

        base += net;
        vatByRate.set(vatRate, (vatByRate.get(vatRate) ?? 0) + Math.round(net * vatRate) / 100);
    }

    const vatRows = [...vatByRate].map(([rate, amount]) => ({ rate, amount }));
    const vat = vatRows.reduce((sum, row) => sum + row.amount, 0);

    return { base, vatRows, vat, total: base + vat };
}
