<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import EmptyState from '@/Components/EmptyState.vue';
import ClientAvatar from '@/Components/ClientAvatar.vue';
import InvoiceStatusBadge from '@/Components/InvoiceStatusBadge.vue';
import DashboardPanel from '@/Pages/Dashboard/Components/DashboardPanel.vue';
import { invoiceGroup } from '@/Pages/Invoices/Utils/invoiceFilters';
import { formatAmount, formatDate } from '@/utils/formatters';
import type { DashboardRecentInvoice } from '@/Pages/Dashboard/Utils/types';

const { t } = useI18n();

defineProps<{
    recent_invoices: DashboardRecentInvoice[]
}>();
</script>

<template>
    <DashboardPanel :title="t('dashboard.recentInvoices.title')">
        <template #actions>
            <Link :href="route('invoices')" class="btn-text text-sm">
                {{ t('dashboard.recentInvoices.viewAll') }}
            </Link>
        </template>

        <EmptyState v-if="recent_invoices.length === 0" helper="invoice_auto_gen" :title="t('invoices.empty.title')" :text="t('invoices.empty.text')">
            <Link :href="route('invoices', { new: 1 })" class="btn btn-primary">{{ t('invoices.empty.button') }}</Link>
        </EmptyState>

        <ul v-else>
            <li v-for="invoice in recent_invoices" :key="invoice.id">
                <Link
                    :href="route('invoices.edit', invoice.id)"
                    class="flex items-center gap-3 px-5 py-2.5 transition-colors hover:bg-gray-50 focus:outline-none focus-visible:bg-gray-100"
                >
                    <ClientAvatar :name="invoice.recipient_name" />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-[15px] font-semibold text-gray-900">{{ invoice.recipient_name || '—' }}</span>
                        <span class="block truncate text-[13px] text-gray-600">
                            {{ invoice.number || '—' }}<span v-if="invoice.created_at" class="hidden sm:inline"> · {{ formatDate(invoice.created_at) }}</span>
                        </span>
                    </span>
                    <span class="flex shrink-0 flex-col items-end gap-1 sm:flex-row-reverse sm:items-center">
                        <span class="text-right text-[15px] font-bold sm:tabular-nums text-gray-900 sm:w-36">{{ formatAmount(invoice.total_price) }} {{ invoice.currency_symbol }}</span>
                        <span class="sm:w-32"><InvoiceStatusBadge :code="invoiceGroup(invoice)" /></span>
                    </span>
                </Link>
            </li>
        </ul>
    </DashboardPanel>
</template>
