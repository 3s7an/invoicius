import type { InvoiceDesignValue } from '@/types';

export type InvoiceDesign = InvoiceDesignValue;

/** Typed as a record so that a design missing here, or one unknown to App\Enums\InvoiceDesign, fails the typecheck. */
const DESIGNS: Record<InvoiceDesign, true> = {
    clean: true,
    header: true,
    receipt: true,
    panel: true,
    classic: true,
    big_total: true,
};

/** In the order they are shown; each has a preview in public/images/invoice-designs. */
export const INVOICE_DESIGNS = Object.keys(DESIGNS) as InvoiceDesign[];
