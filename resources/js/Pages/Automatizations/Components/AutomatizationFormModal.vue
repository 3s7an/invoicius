<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import HelperAvatar from '@/Components/HelperAvatar.vue';
import Modal from '@/Components/Modal.vue';
import AppSelect from '@/Components/AppSelect.vue';
import InputError from '@/Components/InputError.vue';
import Checkbox from '@/Components/Checkbox.vue';
import CloseButton from '@/Components/CloseButton.vue';
import FormField from '@/Components/FormField.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InvoiceItemsTable from '@/Pages/Invoices/Components/InvoiceItemsTable.vue';
import AppDatePicker from '@/Components/AppDatePicker.vue';
import { defaultAutomatizationForm, type AutomatizationFormData } from '@/Pages/Automatizations/Utils/automatizationFormDefaults';
import { AutomatizationType } from '@/Pages/Automatizations/Utils/automatizationTypes';
import { todayYMD } from '@/Pages/Invoices/Utils/helpers';
import type { Automatization, AutomatizationTypeOption } from '../Utils/types';
import { useConfirm } from '@/composables/useConfirm';
import { clearErrorsOnChange, focusFirstError } from '@/utils/formErrors';
import { itemsTotal } from '@/Pages/Invoices/Utils/invoiceTotals';
import { formatAmount } from '@/utils/formatters';
import type { AutomatizationTypeValue, RecipientResource, VatTypeResource } from '@/types';
import type { AuthUser } from '@/types/inertia';

interface Props {
    show: boolean
    automatization?: Automatization | null
    presetType?: AutomatizationTypeValue | null
    recipients: RecipientResource[]
    automatizationTypes: AutomatizationTypeOption[]
    vatTypes: VatTypeResource[]
    currencySymbol?: string
}

const props = withDefaults(defineProps<Props>(), { automatization: null, presetType: null, currencySymbol: '€' });
const emit = defineEmits<{ close: [] }>();

const { t } = useI18n();

const isEdit = computed(() => props.automatization != null);

const defaultVatTypeId = (usePage().props as { auth?: { user: AuthUser } }).auth?.user?.default_vat_type_id ?? null;

const form = useForm<AutomatizationFormData>(
    defaultAutomatizationForm(props.automatization ?? null, props.vatTypes, defaultVatTypeId),
);

if (props.presetType) {
    form.type = props.presetType;
    form.defaults('type', props.presetType);
}

clearErrorsOnChange(form);

const formElement = ref<HTMLFormElement | null>(null);
const { confirmDiscard } = useConfirm();

async function requestClose(): Promise<void> {
    if (await confirmDiscard(isChanged())) emit('close');
}

const isAutoGen = computed(() => form.type === AutomatizationType.InvoiceAutoGen);

/** The helper is already known, so its name and picture replace the choice. */
const selectedHelper = computed(() =>
    isEdit.value || props.presetType
        ? props.automatizationTypes.find((option: AutomatizationTypeOption) => option.value === form.type)
        : undefined,
);

const total = computed(() => itemsTotal(form.items, props.vatTypes));

const submitLabel = computed(() => (isEdit.value ? t('automatizations.form.saveAutomatization') : t('automatizations.form.createAutomatization')));

const isDailySchedule = computed(
    () => props.automatizationTypes.find((option: AutomatizationTypeOption) => option.value === form.type)?.uses_daily_schedule ?? false,
);

const filledIn = () => JSON.stringify([form.recipient_id, form.is_active, form.items]);
const initial = filledIn();
const initialDate = form.date_trigger;

/** Trying out the helpers is not a change worth asking about. */
function isChanged(): boolean {
    return filledIn() !== initial || (!isDailySchedule.value && form.date_trigger !== initialDate);
}

const recipientOptions = computed(() =>
    props.recipients.map((r) => ({
        value: r.id,
        label: r.company_name || r.name || '',
    })),
);

function submitPayload(data: AutomatizationFormData): Record<string, unknown> {
    const payload: Record<string, unknown> = { ...data };

    if (payload.type !== AutomatizationType.InvoiceAutoGen) {
        delete payload.items;
        delete payload.recipient_id;
    }

    return payload;
}

function submitModal(): void {
    const request = form.transform(submitPayload);
    if (isEdit.value && props.automatization) {
        request.put(route('automatizations.update', props.automatization.id), {
            preserveScroll: true,
            onSuccess: () => emit('close'),
            onError: () => focusFirstError(formElement.value),
        });
    } else {
        request.post(route('automatizations.store'), {
            preserveScroll: true,
            onSuccess: () => emit('close'),
            onError: () => focusFirstError(formElement.value),
        });
    }
}

watch(
    () => form.type,
    () => {
        form.clearErrors();

        if (isDailySchedule.value) {
            form.date_trigger = todayYMD();
        }
    },
);
</script>

<template>
    <Modal :show="show" max-width="4xl" :label="selectedHelper?.label ?? t('automatizations.form.newTitle')" @close="requestClose()">
        <!-- Header -->
        <div class="flex shrink-0 items-center gap-4 border-b border-gray-200 px-4 py-4 sm:px-6">
            <HelperAvatar v-if="selectedHelper" :type="selectedHelper.value" class="h-14 w-14" />
            <div class="min-w-0 flex-1">
                <h2 class="text-xl font-bold text-gray-900">{{ selectedHelper?.label ?? t('automatizations.form.newTitle') }}</h2>
                <p class="mt-0.5 text-sm text-gray-600">{{ selectedHelper?.description ?? t('automatizations.form.modalDescription') }}</p>
            </div>
            <CloseButton class="self-start" @click="requestClose()" />
        </div>

        <!-- Body -->
        <form ref="formElement" class="overflow-y-auto px-4 pb-5 sm:px-6 pt-1" @submit.prevent="submitModal">
            <template v-if="!selectedHelper">
                <h3 class="mb-3 mt-5 text-base font-bold text-gray-900">{{ t('automatizations.form.typeSection') }}</h3>

                <div class="grid gap-2.5 sm:grid-cols-3">
                    <label
                        v-for="card in automatizationTypes"
                        :key="card.value"
                        class="flex cursor-pointer items-center gap-3.5 rounded-field border-2 p-3.5 transition focus-within:ring-2 focus-within:ring-primary focus-within:ring-offset-2 sm:flex-col sm:items-start"
                        :class="form.type === card.value
                            ? 'border-primary bg-primary-soft'
                            : 'border-gray-200 bg-white hover:border-gray-300'"
                    >
                        <input v-model="form.type" type="radio" name="auto_type" :value="card.value" class="sr-only">
                        <HelperAvatar :type="card.value" class="h-14 w-14" />
                        <span class="min-w-0">
                            <span class="block text-[15px] font-bold text-gray-900">{{ card.label }}</span>
                            <span class="mt-0.5 block text-[13px] text-gray-600">{{ card.description }}</span>
                        </span>
                    </label>
                </div>
            </template>
            <InputError class="mt-2" :message="form.errors.type" />

            <div class="mt-5 flex flex-col gap-5">
                <div v-if="!isDailySchedule" class="grid gap-x-3 gap-y-4 sm:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                    <FormField v-if="isAutoGen" id="modal-auto-recipient" :label="t('automatizations.form.client')" :error="form.errors.recipient_id">
                        <AppSelect
                            v-model="form.recipient_id"
                            input-id="modal-auto-recipient"
                            :options="recipientOptions"
                            :placeholder="t('automatizations.form.selectClient')"
                            filter
                        />
                    </FormField>

                    <FormField
                        id="modal-auto-trigger"
                        :label="t('automatizations.form.firstRunDate')"
                        :hint="form.type === AutomatizationType.InvoiceReport ? t('automatizations.form.reportHint') : undefined"
                        :error="form.errors.date_trigger"
                    >
                        <AppDatePicker v-model="form.date_trigger" input-id="modal-auto-trigger" />
                    </FormField>
                </div>

                <p v-else class="text-[15px] text-gray-600">{{ t('automatizations.form.overdueHint') }}</p>

                <section v-if="isAutoGen">
                    <h3 class="mb-3 text-base font-bold text-gray-900">{{ t('automatizations.form.items') }}</h3>
                    <InvoiceItemsTable v-model="form.items" :currency-symbol="currencySymbol" :vat-types="vatTypes" :errors="form.errors" />
                </section>

                <label v-if="isEdit" class="flex w-fit cursor-pointer items-center gap-2.5 text-[15px] text-gray-900">
                    <Checkbox v-model:checked="form.is_active" />
                    {{ t('automatizations.form.active') }}
                </label>
            </div>
        </form>

        <!-- Footer -->
        <div class="flex shrink-0 items-center flex-wrap justify-end gap-2 border-t border-gray-200 px-4 py-3.5 sm:px-6">
            <p v-if="isAutoGen" class="mr-auto text-[13px] text-gray-600">
                {{ t('invoices.items.total') }}
                <span class="block whitespace-nowrap text-xl font-bold leading-tight text-gray-900 sm:text-2xl">{{ formatAmount(total) }} {{ currencySymbol }}</span>
            </p>
            <SecondaryButton type="button" @click="requestClose()">{{ t('common.cancel') }}</SecondaryButton>
            <PrimaryButton type="button" :disabled="form.processing" @click="submitModal">
                {{ form.processing ? t('common.saving') : submitLabel }}
            </PrimaryButton>
        </div>
    </Modal>
</template>
