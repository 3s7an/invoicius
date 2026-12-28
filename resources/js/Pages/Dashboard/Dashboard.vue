<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import DashboardSummary from '@/Pages/Dashboard/Components/DashboardSummary.vue';
import DashboardGuard from '@/Pages/Dashboard/Components/DashboardGuard.vue';
import DashboardTodoPanel from '@/Pages/Dashboard/Components/DashboardTodo.vue';
import DashboardRecentInvoices from '@/Pages/Dashboard/Components/DashboardRecentInvoices.vue';
import DashboardHelpers from '@/Pages/Dashboard/Components/DashboardHelpers.vue';
import type { AuthUser } from '@/types/inertia';
import DashboardFirstStepsCard from '@/Pages/Dashboard/Components/DashboardFirstSteps.vue';
import type { InvoiceStats, DashboardFirstSteps, DashboardTodo, DashboardAutomatization, DashboardRecentInvoice } from './Utils/types';

const { t } = useI18n();

const props = defineProps<{
    invoice_stats: InvoiceStats
    currency_symbol: string
    /** Only on an account without invoices. */
    first_steps: DashboardFirstSteps | null
    other_currency_count: number
    todo: DashboardTodo
    recent_invoices: DashboardRecentInvoice[]
    automatizations: DashboardAutomatization[]
}>();

const guardActive = computed(() =>
    props.automatizations.some((helper) => helper.type === 'invoice_due_reminder' && helper.active_count > 0),
);

const userName = computed(() => {
    const user = (usePage().props as { auth?: { user: AuthUser } }).auth?.user;
    return user?.company_name || user?.name || null;
});
</script>

<template>
    <Head :title="t('dashboard.title')" />

    <AuthenticatedLayout>
        <PageHeader :title="t('dashboard.title')">
            <template v-if="userName" #subtitle>
                {{ t(first_steps ? 'dashboard.welcome' : 'dashboard.welcomeBack', { name: userName }) }}
            </template>
            <template v-if="!first_steps" #actions>
                <Link :href="route('invoices', { new: 1 })" class="btn btn-primary">
                    <i class="pi pi-plus text-xs" aria-hidden="true" />
                    {{ t('invoices.newInvoice') }}
                </Link>
            </template>
        </PageHeader>

        <div v-if="first_steps" class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] xl:gap-5">
            <DashboardFirstStepsCard :done="first_steps" />
            <DashboardHelpers :automatizations="automatizations" />
        </div>

        <!-- Two thirds for money and invoices, one third for what needs attention. -->
        <div v-else class="grid grid-cols-1 gap-4 lg:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] xl:gap-5">
            <DashboardSummary class="lg:col-span-2 xl:col-span-1" :stats="invoice_stats" :currency-symbol="currency_symbol" :other-currency-count="other_currency_count" />
            <DashboardGuard :overdue="todo.overdue" :currency-symbol="currency_symbol" :guard-active="guardActive" />

            <DashboardRecentInvoices class="order-last lg:col-span-2 xl:order-none xl:col-span-1" :recent_invoices="recent_invoices" />
            <div class="contents min-w-0 flex-col gap-5 xl:flex">
                <DashboardTodoPanel :todo="todo" :currency-symbol="currency_symbol" />
                <DashboardHelpers class="lg:col-span-2 xl:flex-1" :automatizations="automatizations" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
