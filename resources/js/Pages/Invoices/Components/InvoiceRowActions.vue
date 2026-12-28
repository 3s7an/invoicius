<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppMenu, { type AppMenuItem } from '@/Components/AppMenu.vue';
import { useInvoiceActions } from '../Composables/useInvoiceActions';
import type { InvoiceResource } from '@/types';

const { t } = useI18n();
const { confirmDelete } = useInvoiceActions();

const props = defineProps<{ invoice: InvoiceResource }>();

const emit = defineEmits<{ edit: [] }>();

const items = computed<AppMenuItem[]>(() => [
    { label: t('common.edit'), icon: 'pencil', action: () => emit('edit') },
    { label: t('common.delete'), icon: 'trash', danger: true, action: () => confirmDelete(props.invoice) },
]);
</script>

<template>
    <div class="flex justify-end" @click.stop>
        <a
            :href="route('invoices.pdf', invoice.id)"
            target="_blank"
            rel="noopener noreferrer"
            class="icon-button"
            :title="t('invoices.table.downloadPdf')"
            :aria-label="`${t('invoices.table.downloadPdf')}: ${invoice.number}`"
        >
            <i class="pi pi-download" aria-hidden="true" />
        </a>
        <AppMenu v-slot="{ toggle, open }" :items="items">
            <button
                type="button"
                class="icon-button"
                :title="t('common.moreActions')"
                :aria-label="`${t('common.moreActions')}: ${invoice.number}`"
                aria-haspopup="menu"
                :aria-expanded="open"
                @click="toggle"
            >
                <i class="pi pi-ellipsis-v" aria-hidden="true" />
            </button>
        </AppMenu>
    </div>
</template>
