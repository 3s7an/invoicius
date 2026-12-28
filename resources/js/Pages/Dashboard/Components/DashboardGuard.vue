<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import HelperAvatar from '@/Components/HelperAvatar.vue';
import { formatAmounts } from '@/utils/formatters';
import type { DashboardTodoItem } from '../Utils/types';

const { t } = useI18n();

defineProps<{
    overdue: DashboardTodoItem
    currencySymbol: string
    /** Whether the user gets the e-mails. The card itself works without them. */
    guardActive: boolean
}>();
</script>

<template>
    <section class="flex flex-col rounded-card bg-sidebar p-5 text-white sm:p-6">
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <h2 class="text-[15px] text-sidebar-text">{{ t('dashboard.guard.title') }}</h2>
                <p class="mt-0.5 text-[28px] font-bold leading-tight sm:text-[32px]">
                    {{ overdue.count ? formatAmounts(overdue.amounts.slice(0, 1), currencySymbol) : t('dashboard.guard.okTitle') }}
                </p>
                <p v-if="overdue.amounts.length > 1" class="text-lg font-bold">+ {{ formatAmounts(overdue.amounts.slice(1), currencySymbol) }}</p>
            </div>
            <HelperAvatar type="invoice_due_reminder" class="h-14 w-14 shrink-0" />
        </div>

        <p class="mt-1 text-[15px] text-sidebar-text">
            {{ overdue.count ? t('dashboard.guard.overdue', overdue.count) : t('dashboard.guard.ok') }}
        </p>

        <div v-if="overdue.count || !guardActive" class="mt-auto flex flex-wrap items-center gap-x-5 gap-y-2 pt-5">
            <Link
                v-if="overdue.count"
                :href="route('invoices', { status: 'overdue' })"
                class="btn bg-accent text-accent-contrast hover:bg-accent-hover focus-visible:ring-white focus-visible:ring-offset-sidebar"
            >
                {{ t('dashboard.guard.show') }}
            </Link>
            <Link
                v-if="!guardActive"
                :href="route('automatizations.index')"
                class="py-2 text-[15px] font-semibold text-white underline decoration-white/40 underline-offset-4 hover:decoration-white"
            >
                {{ t('dashboard.guard.enable') }}
            </Link>
        </div>
    </section>
</template>
