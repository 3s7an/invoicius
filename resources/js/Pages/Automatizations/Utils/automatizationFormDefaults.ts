import { AutomatizationType } from '@/Pages/Automatizations/Utils/automatizationTypes';
import { todayYMD } from '@/Pages/Invoices/Utils/helpers';
import { defaultInvoiceItem, type InvoiceItemFormData } from '@/Pages/Invoices/Utils/invoiceFormDefaults';
import { toDateString } from '@/utils/formatters';
import type { VatTypeResource } from '@/types';
import type { Automatization, AutomatizationTypeOption } from './types';

export interface AutomatizationFormData {
    recipient_id: number | string
    type: string
    date_trigger: string
    is_active: boolean
    items: InvoiceItemFormData[]
}

export function automatizationTypeLabel(type: string, automatizationTypes: AutomatizationTypeOption[] = []): string {
    const found = automatizationTypes.find((entry) => entry.value === type);
    return found ? found.label : type;
}

export function defaultAutomatizationForm(
    automatization: Automatization | null = null,
    vatTypes: VatTypeResource[] = [],
    defaultVatTypeId: number | null = null,
): AutomatizationFormData {
    return {
        recipient_id: automatization?.recipient_id ?? '',
        type: automatization?.type ?? AutomatizationType.InvoiceAutoGen,
        date_trigger: automatization?.date_trigger
            ? toDateString(automatization.date_trigger)
            : todayYMD(),
        is_active: automatization?.is_active ?? true,
        items: automatization?.items?.length
            ? automatization.items.map((item) => ({ ...item }))
            : [defaultInvoiceItem(defaultVatTypeId, vatTypes)],
    };
}
