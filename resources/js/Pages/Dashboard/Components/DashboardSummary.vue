<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { formatAmount } from '@/utils/formatters';
import type { InvoiceStats } from '../Utils/types';

const { t } = useI18n();

const props = defineProps<{
    stats: InvoiceStats
    currencySymbol: string
    otherCurrencyCount: number
}>();

const segments = computed(() =>
    (['paid', 'awaiting', 'overdue'] as const).map((key) => ({
        key,
        label: t(`dashboard.summary.${key}`),
        value: Number(props.stats[key]),
        color: `var(--status-${key})`,
    })),
);

const visibleSegments = computed(() => segments.value.filter((segment) => segment.value > 0));

/** A draft has not been sent to anyone yet, so it is not invoiced. */
const total = computed(() => segments.value.reduce((sum, segment) => sum + segment.value, 0));
</script>

<template>
    <section class="card p-5 sm:p-6">
        <h2 class="text-[15px] text-gray-600">{{ t('dashboard.summary.total') }}</h2>
        <div class="mt-0.5 flex flex-wrap items-baseline gap-x-4 gap-y-1">
            <p class="text-[34px] font-bold leading-tight text-gray-900 sm:text-[44px]">{{ formatAmount(total) }} {{ currencySymbol }}</p>
            <p v-if="stats.draft > 0" class="text-[15px] text-gray-600">
                {{ t('dashboard.summary.drafts', { amount: `${formatAmount(stats.draft)} ${currencySymbol}` }) }}
            </p>
        </div>

        <div class="mt-5 flex h-4 gap-1 overflow-hidden rounded-small bg-gray-100" aria-hidden="true">
            <span
                v-for="segment in visibleSegments"
                :key="segment.key"
                class="min-w-[6px] rounded-check"
                :style="{ flex: `${segment.value} 1 0`, background: segment.color }"
            />
        </div>

        <dl class="mt-5 grid grid-cols-2 gap-x-4 gap-y-3 sm:grid-cols-3">
            <div v-for="segment in segments" :key="segment.key" class="min-w-0">
                <dt class="flex items-center gap-2 text-[13px] text-gray-600">
                    <span class="h-[9px] w-[9px] shrink-0 rounded-[3px]" :style="{ background: segment.color }" />
                    {{ segment.label }}
                </dt>
                <dd class="mt-0.5 text-lg font-bold text-gray-900">{{ formatAmount(segment.value) }} {{ currencySymbol }}</dd>
            </div>
        </dl>
        <p v-if="otherCurrencyCount" class="mt-4 text-[13px] text-gray-600">{{ t('dashboard.summary.otherCurrency', otherCurrencyCount) }}</p>
    </section>
</template>
