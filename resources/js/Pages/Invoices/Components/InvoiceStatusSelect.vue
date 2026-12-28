<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppMenu, { type AppMenuItem } from '@/Components/AppMenu.vue';
import { invoiceStatusLabel } from '../Utils/helpers';
import { invoiceGroup, isPastDue } from '../Utils/invoiceFilters';
import { useInvoiceActions } from '../Composables/useInvoiceActions';
import type { InvoiceResource, InvoiceStatusResource } from '@/types';

const { t } = useI18n();
const { updateStatus } = useInvoiceActions();

const props = defineProps<{
    invoice: InvoiceResource
    statuses: InvoiceStatusResource[]
}>();

const current = computed(() => invoiceGroup(props.invoice));

const items = computed<AppMenuItem[]>(() => {
    // The due date decides between "awaiting" and "overdue", so only the one that applies is offered.
    const hidden = isPastDue(props.invoice) ? 'sent' : 'overdue';

    return props.statuses.filter((status) => status.code !== hidden).map((status) => ({
        label: invoiceStatusLabel(status.code, status.name),
        dot: `var(--status-${status.code})`,
        selected: status.code === current.value,
        action: () => { if (status.code !== current.value) updateStatus(props.invoice, status.id); },
    }));
});
</script>

<template>
    <AppMenu v-slot="{ toggle, open }" :items="items">
        <button
            type="button"
            class="invoice-status group/status inline-flex h-8 items-center gap-1.5 whitespace-nowrap rounded-full pl-3 pr-2.5 text-[13px] font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1"
            :class="`invoice-status--${current}`"
            aria-haspopup="menu"
            :aria-expanded="open"
            :aria-label="`${t('invoices.table.statusOf', { number: invoice.number })}: ${invoiceStatusLabel(current)}`"
            @click.stop="toggle"
        >
            {{ invoiceStatusLabel(current) }}
            <i class="pi pi-chevron-down text-[9px] opacity-60" aria-hidden="true" />
        </button>
    </AppMenu>
</template>
