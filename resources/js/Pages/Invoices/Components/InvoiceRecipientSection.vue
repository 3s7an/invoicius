<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import AutoComplete from 'primevue/autocomplete';
import { useI18n } from 'vue-i18n';
import ClientAvatar from '@/Components/ClientAvatar.vue';
import FormField from '@/Components/FormField.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import RecipientFormModal from '@/Pages/Recipients/Components/RecipientFormModal.vue';
import { recipientDetailsFromRecipient, withRecipientLabel } from '../Utils/invoiceFormDefaults';
import { matchesSearch } from '../Utils/invoiceFilters';
import type { InvoiceRecipientData, RecipientResource } from '@/types';

type RecipientOption = RecipientResource & { _label: string };

const { t } = useI18n();

const props = withDefaults(defineProps<{
    recipients?: RecipientResource[]
    /** Client created from this panel; it is picked as soon as it arrives. */
    createdRecipient?: RecipientResource | null
    errors?: Record<string, string | undefined>
}>(), {
    recipients: () => [],
    createdRecipient: null,
    errors: () => ({}),
});

const recipientId = defineModel<number | null>('recipientId', { required: true });
const recipient = defineModel<InvoiceRecipientData>('recipient', { required: true });

const search = ref<RecipientOption | string | null>(null);
const suggestions = ref<RecipientOption[]>([]);
/** The address fields are open only when the user wants to change them. */
const editing = ref(false);
const showNewClient = ref(false);

const options = computed(() => props.recipients.map(withRecipientLabel));

/** No client yet: show the search. Everything else starts with the client's card. */
const isEmpty = computed(() => !recipientId.value && !recipient.value.recipient_name && !editing.value);

const address = computed(() => {
    const { recipient_street, recipient_street_num, recipient_zip, recipient_city } = recipient.value;
    return [
        [recipient_street, recipient_street_num].filter(Boolean).join(' '),
        [recipient_zip, recipient_city].filter(Boolean).join(' '),
    ].filter(Boolean).join(', ');
});

const details = computed(() =>
    [recipient.value.recipient_ico && `${t('recipients.details.ico')} ${recipient.value.recipient_ico}`, address.value]
        .filter(Boolean)
        .join(' · '),
);

function findClients(event: { query?: string }): void {
    suggestions.value = options.value.filter((option) =>
        matchesSearch(event.query ?? '', [option.company_name, option.name, option.ico]),
    );
}

// Opens on a click or the arrow, not on focus: after a failed save the list would cover the error.
const picker = ref<{ overlayVisible: boolean; search: (event: Event, query: string, source: string) => void } | null>(null);

function showAll(event: Event): void {
    if (!search.value && !picker.value?.overlayVisible) picker.value?.search(event, '', 'dropdown');
}

function pick(selected: RecipientResource): void {
    recipientId.value = selected.id;
    recipient.value = recipientDetailsFromRecipient(selected);
    search.value = null;
    editing.value = false;
}

function change(): void {
    recipientId.value = null;
    recipient.value = recipientDetailsFromRecipient(null);
    editing.value = false;
}

function fillIn(): void {
    recipientId.value = null;
    editing.value = true;
}

watch(() => props.createdRecipient, (created) => { if (created) pick(created); }, { immediate: true });

// An error in a hidden field has to be seen.
watch(() => props.errors, (errors) => {
    const inAddress = Object.keys(errors).some((key) => key.startsWith('recipient.') && key !== 'recipient.recipient_name' && errors[key]);
    if (inAddress) editing.value = true;
});

const fieldError = (name: string) => props.errors[`recipient.${name}`];
</script>

<template>
    <div>
        <template v-if="isEmpty">
            <FormField id="invoice-recipient-search" :label="t('invoices.recipient.selectClient')" :error="fieldError('recipient_name')">
                <div class="flex flex-col gap-2 sm:flex-row">
                    <AutoComplete
                        ref="picker"
                        v-model="search"
                        input-id="invoice-recipient-search"
                        :suggestions="suggestions"
                        option-label="_label"
                        :placeholder="t('invoices.recipient.startTyping')"
                        :empty-search-message="t('invoices.recipient.noClient')"
                        :min-length="0"
                        class="min-w-0 flex-1"
                        fluid
                        @click="showAll"
                        @keydown.down="showAll"
                        @complete="findClients"
                        @item-select="(event: { value: RecipientOption }) => pick(event.value)"
                    >
                        <template #option="{ option }">
                            <span class="flex items-center gap-3">
                                <ClientAvatar :name="option._label" />
                                <span class="min-w-0">
                                    <span class="block truncate font-semibold text-gray-900">{{ option._label }}</span>
                                    <span class="block truncate text-[13px] text-gray-600">{{ [option.ico, option.city].filter(Boolean).join(' · ') }}</span>
                                </span>
                            </span>
                        </template>
                    </AutoComplete>
                    <SecondaryButton @click="showNewClient = true">
                        <i class="pi pi-plus text-xs" aria-hidden="true" />
                        {{ t('recipients.newClient') }}
                    </SecondaryButton>
                </div>
            </FormField>
            <button type="button" class="btn-text mt-2 text-sm" @click="fillIn">{{ t('invoices.recipient.fillIn') }}</button>
        </template>

        <div v-else class="rounded-field border border-gray-200 bg-gray-50">
            <div class="flex items-center gap-3 p-3.5">
                <ClientAvatar :name="recipient.recipient_name" class="!bg-white ring-1 ring-gray-200" />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-[15px] font-bold text-gray-900">{{ recipient.recipient_name || t('invoices.recipient.unnamed') }}</p>
                    <p v-if="details" class="text-[13px] text-gray-600">{{ details }}</p>
                </div>
                <div class="flex shrink-0 flex-col items-end gap-x-4 gap-y-1 sm:flex-row">
                    <button type="button" class="btn-text text-sm" :aria-expanded="editing" @click="editing = !editing">
                        {{ editing ? t('invoices.recipient.hideDetails') : t('invoices.recipient.editDetails') }}
                    </button>
                    <button type="button" class="btn-text text-sm" @click="change">{{ t('invoices.recipient.change') }}</button>
                </div>
            </div>

            <div v-if="editing" class="grid grid-cols-6 gap-x-3 gap-y-4 border-t border-gray-200 p-3.5">
                <FormField id="invoice-recipient-name" class="col-span-6" :label="t('recipients.details.name')" :error="fieldError('recipient_name')">
                    <TextInput id="invoice-recipient-name" v-model="recipient.recipient_name" type="text" autocomplete="off" />
                </FormField>
                <FormField id="invoice-recipient-street" class="col-span-4" :label="t('recipients.details.street')" :error="fieldError('recipient_street')">
                    <TextInput id="invoice-recipient-street" v-model="recipient.recipient_street" type="text" autocomplete="off" />
                </FormField>
                <FormField id="invoice-recipient-street-num" class="col-span-2" :label="t('recipients.details.streetNum')" :error="fieldError('recipient_street_num')">
                    <TextInput id="invoice-recipient-street-num" v-model="recipient.recipient_street_num" type="text" autocomplete="off" />
                </FormField>
                <FormField id="invoice-recipient-zip" class="col-span-2 sm:col-span-1" :label="t('recipients.details.zip')" :error="fieldError('recipient_zip')">
                    <TextInput id="invoice-recipient-zip" v-model="recipient.recipient_zip" type="text" autocomplete="off" />
                </FormField>
                <FormField id="invoice-recipient-city" class="col-span-4 sm:col-span-3" :label="t('recipients.details.city')" :error="fieldError('recipient_city')">
                    <TextInput id="invoice-recipient-city" v-model="recipient.recipient_city" type="text" autocomplete="off" />
                </FormField>
                <FormField id="invoice-recipient-state" class="col-span-6 sm:col-span-2" :label="t('recipients.details.country')" :error="fieldError('recipient_state')">
                    <TextInput id="invoice-recipient-state" v-model="recipient.recipient_state" type="text" autocomplete="off" />
                </FormField>
                <FormField id="invoice-recipient-ico" class="col-span-3 sm:col-span-2" :label="t('recipients.details.ico')" :error="fieldError('recipient_ico')">
                    <TextInput id="invoice-recipient-ico" v-model="recipient.recipient_ico" type="text" autocomplete="off" />
                </FormField>
                <FormField id="invoice-recipient-dic" class="col-span-3 sm:col-span-2" :label="t('recipients.details.dic')" :error="fieldError('recipient_dic')">
                    <TextInput id="invoice-recipient-dic" v-model="recipient.recipient_dic" type="text" autocomplete="off" />
                </FormField>
                <FormField id="invoice-recipient-ic-dph" class="col-span-6 sm:col-span-2" :label="t('recipients.details.icDph')" :error="fieldError('recipient_ic_dph')">
                    <TextInput id="invoice-recipient-ic-dph" v-model="recipient.recipient_ic_dph" type="text" autocomplete="off" />
                </FormField>
                <FormField id="invoice-recipient-iban" class="col-span-6" :label="t('recipients.details.iban')" optional :error="fieldError('recipient_iban')">
                    <TextInput id="invoice-recipient-iban" v-model="recipient.recipient_iban" type="text" autocomplete="off" />
                </FormField>
            </div>
        </div>

        <RecipientFormModal v-if="showNewClient" show from-invoice @close="showNewClient = false" />
    </div>
</template>
