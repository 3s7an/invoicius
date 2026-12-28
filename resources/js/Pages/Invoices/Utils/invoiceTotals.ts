import type { InvoiceItemFormData } from './invoiceFormDefaults';
import type { VatTypeResource } from '@/types';

/** Every line is rounded on its own, the same way as on the server, so the preview matches the issued invoice. */
function toCents(value: number): number {
    return Math.round(Number((value * 100).toFixed(6))) / 100;
}

export function lineTotal(item: InvoiceItemFormData): number {
    const quantity = Number.parseFloat(String(item.quantity)) || 0;
    const unitPrice = Number.parseFloat(String(item.unit_price)) || 0;

    return toCents(quantity * unitPrice);
}

export function lineVatAmount(item: InvoiceItemFormData, vatTypes: VatTypeResource[]): number {
    const vatId = item.vat_type_id != null ? Number(item.vat_type_id) : null;
    if (vatId == null) return 0;

    const vatType = vatTypes.find((type) => Number(type.id) === vatId);
    if (!vatType) return 0;

    const code = String(vatType.code || '').toUpperCase();
    if (code === 'MIMO' || code === 'OSVO') return 0;

    const rate = Number.parseFloat(String(vatType.rate ?? vatType.code)) || 0;
    return toCents(lineTotal(item) * (rate / 100));
}

/** Total including VAT. */
export function itemsTotal(items: InvoiceItemFormData[], vatTypes: VatTypeResource[]): number {
    return items.reduce((sum, item) => sum + lineTotal(item) + lineVatAmount(item, vatTypes), 0);
}
