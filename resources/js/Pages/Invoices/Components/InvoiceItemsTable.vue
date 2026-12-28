<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AutoTextarea from '@/Components/AutoTextarea.vue';
import InputError from '@/Components/InputError.vue';
import TextInput from '@/Components/TextInput.vue';
import { defaultInvoiceItem, type InvoiceItemFormData } from '@/Pages/Invoices/Utils/invoiceFormDefaults';
import { lineTotal, lineVatAmount } from '@/Pages/Invoices/Utils/invoiceTotals';
import { formatAmount } from '@/utils/formatters';
import { getUnitOptions } from '@/utils/units';
import { formatVatTypeLabel } from '@/utils/vatTypes';
import type { AuthUser } from '@/types/inertia';
import type { VatTypeResource } from '@/types';

const { t } = useI18n();

const props = withDefaults(defineProps<{
    modelValue?: InvoiceItemFormData[]
    currencySymbol?: string
    vatTypes?: VatTypeResource[]
    /** Form errors; the keys of an item look like "items.0.name". */
    errors?: Record<string, string | undefined>
}>(), {
    modelValue: () => [],
    currencySymbol: '€',
    vatTypes: () => [],
    errors: () => ({}),
});

const emit = defineEmits<{ 'update:modelValue': [value: InvoiceItemFormData[]] }>();

const defaultVatTypeId = (usePage().props as { auth?: { user: AuthUser } }).auth?.user?.default_vat_type_id ?? null;

const newItem = () => defaultInvoiceItem(defaultVatTypeId, props.vatTypes);

// A saved item without VAT (null) must stay without VAT, not fall back to the default.
const items = ref<InvoiceItemFormData[]>(
    props.modelValue.length ? props.modelValue.map((item) => ({ ...newItem(), ...item })) : [newItem()],
);

watch(items, () => emit('update:modelValue', items.value.map((item) => ({ ...item }))), { deep: true });

const unitOptions = computed(() => getUnitOptions());
const vatTypeOptions = computed(() => props.vatTypes.map((vatType) => ({ value: vatType.id, label: formatVatTypeLabel(vatType) })));

const totalWithoutVat = computed(() => items.value.reduce((sum, item) => sum + lineTotal(item), 0));
const totalVat = computed(() => items.value.reduce((sum, item) => sum + lineVatAmount(item, props.vatTypes), 0));

type ItemField = 'name' | 'quantity' | 'unit' | 'unit_price' | 'vat_type_id';

const FIELDS: ItemField[] = ['name', 'quantity', 'unit', 'unit_price', 'vat_type_id'];

const error = (index: number, field: ItemField) => props.errors[`items.${index}.${field}`];
const rowError = (index: number) => FIELDS.map((field) => error(index, field)).find(Boolean);

function setVatType(item: InvoiceItemFormData, event: Event): void {
    const value = (event.target as HTMLSelectElement).value;
    item.vat_type_id = value ? Number(value) : null;
}
</script>

<template>
    <div>
        <InputError v-if="errors.items" class="mb-3" :message="errors.items" />

        <div class="items" :class="{ 'items--vat': vatTypes.length }">
            <div class="items__row items__head" aria-hidden="true">
                <span>{{ t('invoices.items.flatDescription') }}</span>
                <span class="text-right">{{ t('invoices.items.qtyShort') }}</span>
                <span>{{ t('invoices.items.unitShort') }}</span>
                <span class="text-right">{{ t('invoices.items.pricePerUnit') }}</span>
                <span v-if="vatTypes.length">{{ t('invoices.items.vat') }}</span>
                <span class="text-right">{{ t('invoices.items.totalShort') }}</span>
            </div>

            <div v-for="(item, index) in items" :key="index" class="items__item">
                <div class="items__row">
                    <label class="items__cell items__name">
                        <span>{{ t('invoices.items.flatDescription') }}</span>
                        <AutoTextarea v-model="item.name" :invalid="!!error(index, 'name')" />
                    </label>
                    <label class="items__cell">
                        <span>{{ t('invoices.items.quantity') }}</span>
                        <TextInput v-model="item.quantity" type="number" inputmode="decimal" min="0" step="any" class="text-right tabular-nums" :invalid="!!error(index, 'quantity')" />
                    </label>
                    <label class="items__cell">
                        <span>{{ t('invoices.items.unitShort') }}</span>
                        <span class="relative block">
                            <select v-model="item.unit" class="form-control">
                                <option v-for="option in unitOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                            </select>
                            <i class="pi pi-chevron-down items__chevron" aria-hidden="true" />
                        </span>
                    </label>
                    <label class="items__cell">
                        <span>{{ t('invoices.items.pricePerUnit') }}</span>
                        <TextInput v-model="item.unit_price" type="number" inputmode="decimal" min="0" step="0.01" class="text-right tabular-nums" :invalid="!!error(index, 'unit_price')" />
                    </label>
                    <label v-if="vatTypes.length" class="items__cell">
                        <span>{{ t('invoices.items.vat') }}</span>
                        <span class="relative block">
                            <select :value="item.vat_type_id ?? ''" class="form-control" @change="setVatType(item, $event)">
                                <option value="">–</option>
                                <option v-for="option in vatTypeOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                            </select>
                            <i class="pi pi-chevron-down items__chevron" aria-hidden="true" />
                        </span>
                    </label>
                    <p class="items__total">{{ formatAmount(lineTotal(item) + lineVatAmount(item, vatTypes)) }} {{ currencySymbol }}</p>
                    <button
                        v-if="items.length > 1"
                        type="button"
                        class="icon-button icon-button--danger items__remove"
                        :title="t('invoices.items.remove')"
                        :aria-label="`${t('invoices.items.remove')}: ${item.name || index + 1}`"
                        @click="items.splice(index, 1)"
                    >
                        <i class="pi pi-trash text-sm" aria-hidden="true" />
                    </button>
                </div>
                <InputError class="mt-1.5" :message="rowError(index)" />
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-start justify-between gap-x-8 gap-y-4">
            <button type="button" class="btn-text inline-flex h-9 items-center gap-2" @click="items.push(newItem())">
                <i class="pi pi-plus text-xs" aria-hidden="true" />
                {{ t('invoices.items.addItem') }}
            </button>

            <!-- The total itself stays visible in the footer of the panel. -->
            <dl class="ml-auto grid grid-cols-[auto_auto] gap-x-8 gap-y-1 pt-2 text-sm text-gray-600">
                <dt>{{ t('invoices.items.vatBase') }}</dt>
                <dd class="text-right font-semibold tabular-nums text-gray-900">{{ formatAmount(totalWithoutVat) }} {{ currencySymbol }}</dd>
                <dt>{{ t('invoices.items.vatLabel') }}</dt>
                <dd class="text-right font-semibold tabular-nums text-gray-900">{{ formatAmount(totalVat) }} {{ currencySymbol }}</dd>
            </dl>
        </div>
    </div>
</template>

<style scoped>
.items { container-type: inline-size; }

/* Narrow panel: every item is a small card with labels next to its inputs. */
.items__row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.75rem;
}
.items__head { display: none; }
.items__item {
    padding: 0.875rem;
    border: 1px solid var(--color-gray-200);
    border-radius: var(--radius-field);
}
.items__item + .items__item { margin-top: 0.75rem; }
.items__name { grid-column: 1 / -1; }
.items__cell > span:first-child {
    display: block;
    margin-bottom: 0.25rem;
    font-size: 0.8125rem;
    color: var(--color-gray-500);
}
.items__total {
    align-self: center;
    font-size: 0.9375rem;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
    color: var(--color-gray-900);
}
.items__remove { justify-self: end; }
.items__chevron {
    position: absolute;
    right: 0.75rem;
    top: 50%;
    transform: translateY(-50%);
    font-size: 0.6875rem;
    color: var(--color-gray-500);
    pointer-events: none;
}

/* Wide panel: one row per item under shared column names. */
@container (min-width: 620px) {
    .items__row {
        grid-template-columns: minmax(0, 1fr) 72px 88px 108px 104px 40px;
        gap: 0.5rem;
        align-items: start;
    }
    .items--vat .items__row { grid-template-columns: minmax(0, 1fr) 72px 88px 108px 100px 104px 40px; }
    .items__head {
        display: grid;
        margin-bottom: 0.375rem;
        font-size: 0.8125rem;
        font-weight: 600;
        color: var(--color-gray-900);
    }
    .items__item {
        padding: 0;
        border: 0;
    }
    .items__item + .items__item { margin-top: 0.5rem; }
    .items__name { grid-column: auto; }
    .items__cell > span:first-child:not(:only-child) {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip-path: inset(50%);
    }
    .items__total {
        align-self: start;
        line-height: 2.75rem;
        text-align: right;
    }
}
</style>
