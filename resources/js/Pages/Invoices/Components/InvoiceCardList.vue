<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import ClientAvatar from '@/Components/ClientAvatar.vue';
import { formatAmount, formatDate } from '@/utils/formatters';
import InvoiceRowActions from './InvoiceRowActions.vue';
import InvoiceStatusSelect from './InvoiceStatusSelect.vue';
import { daysLate } from '../Utils/invoiceFilters';
import type { InvoiceResource, InvoiceStatusResource } from '@/types';

const { t } = useI18n();

defineProps<{
    invoices: InvoiceResource[]
    invoice_statuses: InvoiceStatusResource[]
}>();

const emit = defineEmits<{ edit: [InvoiceResource] }>();
</script>

<template>
    <ul class="divide-y divide-gray-200">
        <li v-for="invoice in invoices" :key="invoice.id" class="px-4 pb-2.5 pt-4">
            <button type="button" class="flex w-full items-center gap-3 rounded-small text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-primary" @click="emit('edit', invoice)">
                <ClientAvatar :name="invoice.recipient_name" />
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-[15px] font-bold text-gray-900">{{ invoice.recipient_name || '—' }}</span>
                    <span class="block truncate text-[13px] text-gray-600">{{ invoice.number }}</span>
                </span>
                <span class="shrink-0 text-right">
                    <span class="block text-[15px] font-bold text-gray-900">{{ formatAmount(invoice.total_price) }} {{ invoice.currency_symbol }}</span>
                    <span v-if="daysLate(invoice)" class="block text-[13px] text-danger">{{ t('invoices.table.late', daysLate(invoice)) }}</span>
                    <span v-else-if="invoice.due_date" class="block text-[13px] text-gray-600">{{ formatDate(invoice.due_date) }}</span>
                </span>
            </button>
            <div class="mt-1.5 flex items-center justify-between gap-2">
                <InvoiceStatusSelect :invoice="invoice" :statuses="invoice_statuses" />
                <InvoiceRowActions :invoice="invoice" @edit="emit('edit', invoice)" />
            </div>
        </li>
    </ul>
</template>
