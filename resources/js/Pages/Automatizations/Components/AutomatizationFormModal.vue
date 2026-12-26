<script setup lang="ts">
import { computed, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import Modal from '@/Components/Modal.vue';
import AppSelect from '@/Components/AppSelect.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InvoiceItemsTable from '@/Pages/Invoices/Components/InvoiceItemsTable.vue';
import DatePicker from 'primevue/datepicker';
import { defaultAutomatizationForm, type AutomatizationFormData } from '@/Pages/Automatizations/Utils/automatizationFormDefaults';
import { AutomatizationType } from '@/Pages/Automatizations/Utils/automatizationTypes';
import { todayYMD, toYMD, ymdToDate } from '@/Pages/Invoices/Utils/helpers';
import type { Automatization, AutomatizationTypeOption } from '../Utils/types';
import type { RecipientResource, VatTypeResource } from '@/types';
import type { AuthUser } from '@/types/inertia';

interface Props {
    show: boolean
    automatization?: Automatization | null
    recipients: RecipientResource[]
    automatizationTypes: AutomatizationTypeOption[]
    vatTypes: VatTypeResource[]
    currencySymbol?: string
}

const props = withDefaults(defineProps<Props>(), { automatization: null, currencySymbol: '€' });
const emit = defineEmits<{ close: [] }>();

const { t } = useI18n();

const isEdit = computed(() => props.automatization != null);

const defaultVatTypeId = (usePage().props as { auth?: { user: AuthUser } }).auth?.user?.default_vat_type_id ?? null;

const form = useForm<AutomatizationFormData>(
    defaultAutomatizationForm(props.automatization ?? null, props.vatTypes, defaultVatTypeId),
);

const isAutoGen = computed(() => form.type === AutomatizationType.InvoiceAutoGen);

const itemsError = computed(() => {
    const errors = form.errors as Record<string, string>;
    const key = Object.keys(errors).find((name) => name === 'items' || name.startsWith('items.'));
    return key ? errors[key] : '';
});

const heading = computed(() => (isEdit.value ? t('automatizations.form.editTitle') : t('automatizations.form.newTitle')));
const submitLabel = computed(() => (isEdit.value ? t('automatizations.form.saveAutomatization') : t('automatizations.form.createAutomatization')));

const isDailySchedule = computed(
    () => props.automatizationTypes.find((option: AutomatizationTypeOption) => option.value === form.type)?.uses_daily_schedule ?? false,
);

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
        });
    } else {
        request.post(route('automatizations.store'), {
            preserveScroll: true,
            onSuccess: () => emit('close'),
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
    <Modal :show="show" max-width="4xl" @close="emit('close')">
        <!-- Header -->
        <div class="flex shrink-0 items-start gap-3 border-b border-gray-200 px-6 py-4">
            <div class="flex-1">
                <h2 class="text-xl font-semibold text-gray-900">{{ heading }}</h2>
                <p class="mt-0.5 text-[13px] text-gray-500">{{ t('automatizations.form.modalDescription') }}</p>
            </div>
            <button
                type="button"
                class="mt-0.5 shrink-0 rounded p-1 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600"
                @click="emit('close')"
            >
                <i class="pi pi-times text-xl" aria-hidden="true" />
                <span class="sr-only">{{ t('common.close') }}</span>
            </button>
        </div>

        <!-- Body -->
        <form class="overflow-y-auto px-6 pb-5 pt-1" @submit.prevent="submitModal">
            <!-- ── Typ automatizácie ── -->
            <div class="flex items-center gap-2.5 mb-3.5 mt-[22px]">
                <span class="text-[11px] font-semibold uppercase tracking-[0.08em] text-gray-400 whitespace-nowrap">{{ t('automatizations.form.typeSection') }}</span>
                <span class="flex-1 h-px bg-gray-200" />
            </div>

            <div v-if="!isEdit" class="flex flex-col gap-2.5">
                <label
                    v-for="card in automatizationTypes"
                    :key="card.value"
                    class="flex cursor-pointer items-start gap-3.5 rounded-md border-2 p-3 transition"
                    :class="form.type === card.value
                        ? 'border-emerald-500 bg-emerald-50'
                        : 'border-gray-200 bg-white hover:border-gray-300'"
                >
                    <input
                        type="radio"
                        name="auto_type"
                        :value="card.value"
                        v-model="form.type"
                        class="mt-0.5 shrink-0 accent-emerald-500"
                    >
                    <span
                        class="flex h-[34px] w-[34px] shrink-0 items-center justify-center rounded-md transition"
                        :class="form.type === card.value
                            ? 'bg-emerald-500 text-white'
                            : 'bg-gray-100 text-gray-500'"
                    >
                        <i :class="`pi ${card.icon}`" class="text-[15px]" aria-hidden="true" />
                    </span>
                    <div>
                        <div class="text-sm font-semibold text-gray-900">{{ card.label }}</div>
                        <div class="mt-0.5 text-[13px] text-gray-500">{{ card.description }}</div>
                    </div>
                </label>
            </div>

            <div v-else class="rounded-lg bg-gray-50 px-4 py-3 text-sm text-gray-700">
                {{ t('automatizations.form.typeLabel') }} <span class="font-medium">{{ automatization?.type_label }}</span>
            </div>
            <InputError class="mt-2" :message="form.errors.type" />

            <!-- ── Nastavenia ── -->
            <div class="flex items-center gap-2.5 mb-3.5 mt-[22px]">
                <span class="text-[11px] font-semibold uppercase tracking-[0.08em] text-gray-400 whitespace-nowrap">{{ t('automatizations.form.settingsSection') }}</span>
                <span class="flex-1 h-px bg-gray-200" />
            </div>

            <div class="flex flex-col gap-3.5">
                <div v-if="isAutoGen">
                    <InputLabel for="modal-auto-recipient" :value="t('automatizations.form.client')" />
                    <AppSelect
                        inputId="modal-auto-recipient"
                        v-model="form.recipient_id"
                        :options="recipientOptions"
                        :placeholder="t('automatizations.form.selectClient')"
                        show-clear
                        filter
                        class="mt-1"
                    />
                    <InputError class="mt-1" :message="form.errors.recipient_id" />
                </div>

                <div v-if="!isDailySchedule">
                    <InputLabel for="modal-auto-trigger" :value="t('automatizations.form.firstRunDate')" />
                    <DatePicker
                        inputId="modal-auto-trigger"
                        :modelValue="ymdToDate(form.date_trigger)"
                        showIcon
                        iconDisplay="input"
                        fluid
                        class="mt-1"
                        @update:model-value="(d: unknown) => { form.date_trigger = (d instanceof Date) ? toYMD(d) : '' }"
                    />
                    <p v-if="form.type === AutomatizationType.InvoiceReport" class="mt-1 text-xs text-gray-500">
                        {{ t('automatizations.form.reportHint') }}
                    </p>
                    <InputError class="mt-1" :message="form.errors.date_trigger" />
                </div>

                <p v-else class="text-sm text-gray-600">
                    {{ t('automatizations.form.overdueHint') }}
                </p>

                <div v-if="isAutoGen">
                    <InputLabel :value="t('automatizations.form.items')" class="mb-2" />
                    <InvoiceItemsTable
                        v-model="form.items"
                        :currency-symbol="currencySymbol"
                        :vat-types="vatTypes"
                        :error="itemsError"
                        :card="false"
                    />
                </div>

                <div v-if="isEdit" class="flex items-center gap-2 pt-1">
                    <input
                        id="modal-auto-active"
                        type="checkbox"
                        v-model="form.is_active"
                        class="rounded border-gray-300 text-emerald-600 shadow-sm focus:ring-emerald-500"
                    >
                    <InputLabel for="modal-auto-active" :value="t('automatizations.form.active')" class="mb-0" />
                </div>
            </div>
        </form>

        <!-- Footer -->
        <div class="flex shrink-0 items-center justify-end gap-2 border-t border-gray-200 bg-gray-50 px-6 py-3.5">
            <SecondaryButton type="button" @click="emit('close')">{{ t('common.cancel') }}</SecondaryButton>
            <PrimaryButton type="button" :disabled="form.processing" @click="submitModal">
                {{ form.processing ? t('common.saving') : submitLabel }}
            </PrimaryButton>
        </div>
    </Modal>
</template>
