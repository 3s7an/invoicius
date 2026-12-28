import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { clearErrorsOnChange } from '@/utils/formErrors';
import { createInvoiceFormDefaults } from '../Utils/invoiceFormDefaults';
import type { AuthUser } from '@/types/inertia';
import type { InvoiceResource, RecipientResource, CurrencyResource, VatTypeResource, InvoiceFormData } from '@/types';

interface InvoiceFormProps {
    mode?: 'create' | 'edit'
    invoice?: InvoiceResource | null
    recipients?: RecipientResource[]
    suggestedNumber?: string
    currencies?: CurrencyResource[]
    vatTypes?: VatTypeResource[]
    defaultCurrencyId?: number | null
}

export function useInvoiceForm(props: InvoiceFormProps, user: AuthUser | undefined) {
    const { t } = useI18n();
    const isEdit = computed(() => props.mode === 'edit');
    const sourceInvoice = computed(() => props.invoice ?? ({} as InvoiceResource));

    const form = useForm<InvoiceFormData>(
        createInvoiceFormDefaults({
            mode: props.mode,
            invoice: props.invoice,
            suggestedNumber: props.suggestedNumber,
            currencies: props.currencies,
            defaultCurrencyId: props.defaultCurrencyId,
            vatTypes: props.vatTypes,
            user,
        })
    );

    clearErrorsOnChange(form);

    const currencySymbol = computed(() => {
        const currencyId = Number(form.currency_id);
        const currency = (props.currencies ?? []).find((item) => Number(item.id) === currencyId);

        return currency?.symbol ?? '';
    });

    const heading = computed(() =>
        isEdit.value
            ? t('invoices.form.editInvoice', { number: sourceInvoice.value?.number ?? '' })
            : t('invoices.form.newInvoice')
    );

    const submitLabel = computed(() => (isEdit.value ? t('invoices.form.saveInvoice') : t('invoices.form.createInvoice')));
    const processingLabel = computed(() => (isEdit.value ? t('common.saving') : t('common.creating')));
    const errors = computed(() => form.errors as Record<string, string | undefined>);

    return { form, errors, heading, submitLabel, processingLabel, currencySymbol };
}
