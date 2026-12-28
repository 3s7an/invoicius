<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { formatAmount } from '@/utils/formatters';
import { INVOICE_FILTERS, invoiceGroup, type InvoiceFilter } from '../Utils/invoiceFilters';
import type { InvoiceResource } from '@/types';

const { t } = useI18n();

const model = defineModel<InvoiceFilter>({ required: true });

const props = defineProps<{
    invoices: InvoiceResource[]
    /** The main currency; its total comes first. */
    currencySymbol: string
}>();

/** One total per currency, never added together. */
function totals(invoices: InvoiceResource[]): string[] {
    const sums = new Map([[props.currencySymbol, 0]]);
    invoices.forEach(({ currency_symbol, total_price }) => sums.set(currency_symbol, (sums.get(currency_symbol) ?? 0) + Number(total_price)));

    // An empty main currency is left out when there is money in another one.
    const shown = [...sums].filter(([, sum]) => sum > 0);

    return (shown.length ? shown : [[props.currencySymbol, 0] as const]).map(([symbol, sum]) => `${formatAmount(sum)} ${symbol}`);
}

const filters = computed(() =>
    INVOICE_FILTERS.map((key) => {
        const invoices = key === 'all' ? props.invoices : props.invoices.filter((invoice) => invoiceGroup(invoice) === key);

        return {
            key,
            count: invoices.length,
            totals: totals(invoices),
        };
    }),
);
</script>

<template>
    <div
        class="-mx-4 flex gap-2 overflow-x-auto px-4 py-0.5 md:mx-0 md:px-0 xl:grid xl:grid-cols-5 xl:gap-2.5"
        role="group"
        :aria-label="t('invoices.filters.label')"
    >
        <button
            v-for="filter in filters"
            :key="filter.key"
            type="button"
            :aria-pressed="model === filter.key"
            class="flex min-w-max flex-1 shrink-0 flex-col items-start rounded-field border px-3.5 py-3 text-left xl:px-4 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
            :class="model === filter.key
                ? 'border-primary bg-primary-soft ring-1 ring-inset ring-primary'
                : 'border-line bg-white hover:border-gray-400'"
            @click="model = filter.key"
        >
            <span class="flex items-center gap-2 whitespace-nowrap text-[13px] text-gray-600">
                <span
                    v-if="filter.key !== 'all'"
                    class="h-[9px] w-[9px] shrink-0 rounded-[3px]"
                    :style="{ background: `var(--status-${filter.key})` }"
                />
                {{ t(`invoices.filters.${filter.key}`) }} ({{ filter.count }})
            </span>
            <span class="block whitespace-nowrap text-lg font-bold text-gray-900">{{ filter.totals[0] }}</span>
            <span v-for="total in filter.totals.slice(1)" :key="total" class="block whitespace-nowrap text-[13px] text-gray-600">+ {{ total }}</span>
        </button>
    </div>
</template>
