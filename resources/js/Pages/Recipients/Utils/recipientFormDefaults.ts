import { nullIfBlank } from '@/Pages/Invoices/Utils/helpers';
import type { RecipientResource } from '@/types';

export interface RecipientFormData {
    name: string
    company_name: string
    email: string
    street: string
    street_num: string
    city: string
    zip: string
    state: string
    ico: string
    dic: string
    ic_dph: string
    iban: string
    from_invoice: boolean
    from_first_steps: boolean
}

/** Most clients are from Slovakia, so the country does not have to be picked. */
const DEFAULT_COUNTRY = 'SK';

export function createRecipientFormDefaults({
    mode,
    recipient,
    fromInvoice,
    fromFirstSteps,
}: {
    mode?: 'create' | 'edit'
    recipient?: RecipientResource | null
    fromInvoice?: boolean
    fromFirstSteps?: boolean
}): RecipientFormData {
    const isEdit = mode === 'edit';
    const source = recipient ?? null;

    return {
        name: isEdit ? (source?.name ?? '') : '',
        company_name: isEdit ? (source?.company_name ?? '') : '',
        email: isEdit ? (source?.email ?? '') : '',
        street: isEdit ? (source?.street ?? '') : '',
        street_num: isEdit ? (source?.street_num ?? '') : '',
        city: isEdit ? (source?.city ?? '') : '',
        zip: isEdit ? (source?.zip ?? '') : '',
        state: isEdit ? (source?.state ?? '') : DEFAULT_COUNTRY,
        ico: isEdit ? (source?.ico ?? '') : '',
        dic: isEdit ? (source?.dic ?? '') : '',
        ic_dph: isEdit ? (source?.ic_dph ?? '') : '',
        iban: isEdit ? (source?.iban ?? '') : '',
        from_invoice: Boolean(fromInvoice),
        from_first_steps: Boolean(fromFirstSteps),
    };
}

export function recipientPayload(data: RecipientFormData) {
    return {
        name: nullIfBlank(data.name),
        company_name: nullIfBlank(data.company_name),
        email: nullIfBlank(data.email),
        street: nullIfBlank(data.street),
        street_num: nullIfBlank(data.street_num),
        city: nullIfBlank(data.city),
        zip: nullIfBlank(data.zip),
        state: nullIfBlank(data.state),
        ico: nullIfBlank(data.ico),
        dic: nullIfBlank(data.dic),
        ic_dph: nullIfBlank(data.ic_dph),
        iban: nullIfBlank(data.iban),
        from_invoice: Boolean(data.from_invoice),
        from_first_steps: Boolean(data.from_first_steps),
    };
}
