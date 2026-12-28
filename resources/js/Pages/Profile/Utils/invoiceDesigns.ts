/** Same values as App\Enums\InvoiceDesign; each has a preview in public/images/invoice-designs. */
export const INVOICE_DESIGNS = ['clean', 'header', 'receipt', 'panel', 'classic', 'big_total'] as const;

export type InvoiceDesign = (typeof INVOICE_DESIGNS)[number];
