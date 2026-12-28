<script setup lang="ts">
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppDatePicker from '@/Components/AppDatePicker.vue';
import AppDrawer from '@/Components/AppDrawer.vue';
import AppSelect from '@/Components/AppSelect.vue';
import FormField from '@/Components/FormField.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import InvoiceItemsTable from './InvoiceItemsTable.vue';
import InvoiceRecipientSection from './InvoiceRecipientSection.vue';
import MissingBillingNotice from './MissingBillingNotice.vue';
import { useConfirm } from '@/composables/useConfirm';
import { focusFirstError } from '@/utils/formErrors';
import { useInvoiceForm } from '../Composables/useInvoiceForm';
import { invoicePayload } from '../Utils/invoiceFormDefaults';
import { itemsTotal } from '../Utils/invoiceTotals';
import { formatAmount } from '@/utils/formatters';
import { currencyName } from '../Utils/helpers';
import type { AuthUser } from '@/types/inertia';
import type { InvoiceResource, RecipientResource, CurrencyResource, VatTypeResource } from '@/types';

const { t } = useI18n();

interface Props {
    show: boolean
    invoice?: InvoiceResource | null
    createdRecipient?: RecipientResource | null
    recipients?: RecipientResource[]
    suggestedNumber?: string
    currencies?: CurrencyResource[]
    vatTypes?: VatTypeResource[]
    defaultCurrencyId?: number | null
}

const props = withDefaults(defineProps<Props>(), {
    invoice: null,
    createdRecipient: null,
    recipients: () => [],
    suggestedNumber: '',
    currencies: () => [],
    vatTypes: () => [],
    defaultCurrencyId: null,
});

const emit = defineEmits<{ close: [] }>();

const user = (usePage().props as { auth?: { user: AuthUser } }).auth?.user;
const isEdit = computed(() => props.invoice != null);

const {
    form,
    errors,
    heading,
    submitLabel,
    processingLabel,
    currencySymbol,
} = useInvoiceForm(
    {
        mode: isEdit.value ? 'edit' : 'create',
        invoice: props.invoice,
        recipients: props.recipients,
        suggestedNumber: props.suggestedNumber,
        currencies: props.currencies,
        vatTypes: props.vatTypes,
        defaultCurrencyId: props.defaultCurrencyId,
    },
    user,
);

const total = computed(() => itemsTotal(form.items, props.vatTypes));

const currencyOptions = computed(() =>
    (props.currencies ?? []).map((c) => ({ value: c.id, label: `${currencyName(c.symbol, c.name)} (${c.symbol})` })),
);

const formElement = ref<HTMLFormElement | null>(null);

const { confirmDiscard } = useConfirm();

async function requestClose(): Promise<void> {
    if (await confirmDiscard(form.isDirty)) emit('close');
}

function submitDrawer(): void {
    const request = form.transform(invoicePayload);
    const options = {
        preserveScroll: true,
        onSuccess: () => emit('close'),
        onError: () => focusFirstError(formElement.value),
    };

    if (props.invoice) {
        request.put(route('invoices.update', props.invoice.id), options);
    } else {
        request.post(route('invoices.store'), options);
    }
}
</script>

<template>
    <AppDrawer
        :show="show"
        :title="heading"
        :badge="!isEdit ? form.number : undefined"
        @close="requestClose"
    >
        <form ref="formElement" class="space-y-7 pt-5" @submit.prevent="submitDrawer">
            <MissingBillingNotice />

            <section>
                <h3 class="mb-3 text-base font-bold text-gray-900">{{ t('invoices.sections.client') }}</h3>
                <InvoiceRecipientSection
                    v-model:recipient-id="form.recipient_id"
                    v-model:recipient="form.recipient"
                    :recipients="recipients"
                    :created-recipient="createdRecipient"
                    :errors="errors"
                />
            </section>

            <section>
                <h3 class="mb-3 text-base font-bold text-gray-900">{{ t('invoices.sections.basicData') }}</h3>
                <div class="grid grid-cols-2 gap-x-3 gap-y-4 sm:grid-cols-6">
                    <FormField id="drawer-number" class="sm:col-span-2" :label="t('invoices.header.number')" :error="errors.number">
                        <TextInput id="drawer-number" v-model="form.number" type="text" autocomplete="off" />
                    </FormField>
                    <FormField id="drawer-issue-date" class="sm:col-span-2" :label="t('invoices.header.issueDate')" :error="errors.issue_date">
                        <AppDatePicker v-model="form.issue_date" input-id="drawer-issue-date" />
                    </FormField>
                    <FormField id="drawer-due-date" class="sm:col-span-2" :label="t('invoices.header.dueDate')" :error="errors.due_date">
                        <AppDatePicker v-model="form.due_date" input-id="drawer-due-date" />
                    </FormField>
                    <FormField id="drawer-vs" class="sm:col-span-2" :label="t('invoices.header.variableSymbol')" :error="errors.variable_symbol">
                        <TextInput id="drawer-vs" v-model="form.variable_symbol" type="text" inputmode="numeric" autocomplete="off" />
                    </FormField>
                    <FormField id="drawer-currency" class="col-span-2" :label="t('invoices.header.currency')" :error="errors.currency_id">
                        <AppSelect v-model="form.currency_id" input-id="drawer-currency" :options="currencyOptions" />
                    </FormField>
                </div>
            </section>

            <section>
                <h3 class="mb-3 text-base font-bold text-gray-900">{{ t('invoices.sections.items') }}</h3>
                <InvoiceItemsTable v-model="form.items" :currency-symbol="currencySymbol" :vat-types="vatTypes" :errors="errors" />
            </section>
        </form>

        <template #footer>
            <div class="flex flex-wrap items-center justify-end gap-2">
                <p class="mr-auto text-[13px] text-gray-600">
                    {{ t('invoices.items.total') }}
                    <span class="block whitespace-nowrap text-xl font-bold leading-tight text-gray-900 sm:text-2xl">{{ formatAmount(total) }} {{ currencySymbol }}</span>
                </p>
                <SecondaryButton type="button" @click="requestClose">{{ t('common.cancel') }}</SecondaryButton>
                <PrimaryButton type="button" :disabled="form.processing" @click="submitDrawer">
                    {{ form.processing ? processingLabel : submitLabel }}
                </PrimaryButton>
            </div>
        </template>
    </AppDrawer>
</template>
