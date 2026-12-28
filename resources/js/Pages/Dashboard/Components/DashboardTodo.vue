<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import DashboardPanel from '@/Pages/Dashboard/Components/DashboardPanel.vue';
import { formatAmounts } from '@/utils/formatters';
import type { DashboardTodo } from '../Utils/types';

const { t } = useI18n();

const props = defineProps<{
    todo: DashboardTodo
    currencySymbol: string
}>();

const rows = computed(() => [
    { key: 'due_soon', status: 'awaiting', href: route('invoices', { status: 'sent' }), ...props.todo.due_soon },
    { key: 'drafts', status: 'draft', href: route('invoices', { status: 'draft' }), ...props.todo.drafts },
]);
</script>

<template>
    <DashboardPanel :title="t('dashboard.todo.title')">
        <ul>
            <li v-for="row in rows" :key="row.key">
                <Link :href="row.href" class="group flex items-center gap-3 px-5 py-2.5 transition-colors hover:bg-gray-50 focus:outline-none focus-visible:bg-gray-100">
                    <span class="h-9 w-1 shrink-0 rounded-full" :style="{ background: row.count ? `var(--status-${row.status})` : 'var(--color-gray-200)' }" />
                    <span class="min-w-0 flex-1">
                        <span class="block text-[15px] font-semibold text-gray-900">{{ t(`dashboard.todo.${row.key}`) }}</span>
                        <span class="block text-[13px] text-gray-600">{{ row.count ? t('dashboard.todo.count', row.count) : t('dashboard.todo.none') }}</span>
                    </span>
                    <span v-if="row.count" class="text-right text-[15px] font-bold text-gray-900">{{ formatAmounts(row.amounts, currencySymbol) }}</span>
                    <i class="pi pi-chevron-right text-[11px] text-gray-400 transition-transform group-hover:translate-x-0.5" aria-hidden="true" />
                </Link>
            </li>
        </ul>
    </DashboardPanel>
</template>
