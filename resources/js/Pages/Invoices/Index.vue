<template>
    <Head :title="t('invoices.pageTitle')" />

    <AuthenticatedLayout>
        <PageHeader :title="t('invoices.pageTitle')">
            <template #subtitle>{{ t('invoices.totalCount', invoices.length) }}</template>
            <template #actions>
                <button type="button" class="btn btn-primary" @click="openCreate">
                    <i class="pi pi-plus text-xs" aria-hidden="true" />
                    {{ t('invoices.newInvoice') }}
                </button>
            </template>
        </PageHeader>

        <div class="space-y-4">
            <InvoiceFilters v-if="invoices.length" v-model="filter" :invoices="invoices" :currency-symbol="currencySymbol" />

            <SearchInput v-if="invoices.length" v-model="search" :placeholder="t('invoices.searchPlaceholder')" />

            <div class="card overflow-hidden">
                <EmptyState
                    v-if="invoices.length === 0"
                    helper="invoice_auto_gen"
                    :title="t('invoices.empty.title')"
                    :text="t('invoices.empty.text')"
                >
                    <button type="button" class="btn btn-primary" @click="openCreate">{{ t('invoices.empty.button') }}</button>
                </EmptyState>

                <EmptyState
                    v-else-if="filtered.length === 0"
                    :title="search ? t('common.nothingFound', { query: search }) : t('invoices.table.noResults')"
                >
                    <button type="button" class="btn btn-secondary" @click="resetFilters">{{ t('invoices.table.showAll') }}</button>
                </EmptyState>

                <template v-else>
                    <InvoiceCardList
                        class="lg:hidden"
                        :invoices="filtered"
                        :invoice_statuses="invoice_statuses"
                        @edit="openEdit"
                    />

                    <table class="app-table hidden table-fixed lg:table">
                        <thead>
                            <tr>
                                <th>{{ t('invoices.table.clientAndNumber') }}</th>
                                <th class="hidden w-[13%] xl:table-cell">{{ t('invoices.table.issued') }}</th>
                                <th class="w-[108px] xl:w-[13%]">{{ t('invoices.table.due') }}</th>
                                <th class="w-[122px] !text-right xl:w-[15%]">{{ t('invoices.table.amount') }}</th>
                                <th class="w-[172px] !pl-5 xl:w-[18%] xl:!pl-8">{{ t('invoices.table.status') }}</th>
                                <th class="w-[104px] xl:w-[116px]"><span class="sr-only">{{ t('common.actions') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="invoice in filtered" :key="invoice.id" class="cursor-pointer" @click="openEdit(invoice)">
                                <td>
                                    <div class="flex items-center gap-3">
                                        <ClientAvatar :name="invoice.recipient_name" />
                                        <div class="min-w-0">
                                            <button
                                                type="button"
                                                class="block max-w-full truncate rounded-check text-left font-semibold text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                                :title="invoice.recipient_name ?? undefined"
                                                @click.stop="openEdit(invoice)"
                                            >
                                                {{ invoice.recipient_name || '—' }}
                                            </button>
                                            <p class="truncate text-[13px] text-gray-600">{{ invoice.number }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="hidden whitespace-nowrap xl:table-cell">{{ formatDate(invoice.issue_date) }}</td>
                                <td class="whitespace-nowrap">
                                    {{ formatDate(invoice.due_date) }}
                                    <p v-if="daysLate(invoice)" class="text-[13px] text-danger">{{ t('invoices.table.late', daysLate(invoice)) }}</p>
                                </td>
                                <td class="whitespace-nowrap text-right font-bold tabular-nums text-gray-900">{{ formatAmount(invoice.total_price) }} {{ invoice.currency_symbol }}</td>
                                <td class="!pl-5 xl:!pl-8"><InvoiceStatusSelect :invoice="invoice" :statuses="invoice_statuses" /></td>
                                <td><InvoiceRowActions :invoice="invoice" @edit="openEdit(invoice)" /></td>
                            </tr>
                        </tbody>
                    </table>
                </template>
            </div>
        </div>
    </AuthenticatedLayout>

    <InvoiceDrawer
        :key="drawerKey"
        :show="showDrawer"
        :invoice="editingInvoice"
        :created-recipient="createdRecipient"
        :recipients="recipients"
        :suggested-number="suggested_number"
        :currencies="currencies"
        :vat-types="vat_types"
        :default-currency-id="default_currency_id"
        @close="showDrawer = false"
    />
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ClientAvatar from '@/Components/ClientAvatar.vue';
import PageHeader from '@/Components/PageHeader.vue';
import SearchInput from '@/Components/SearchInput.vue';
import InvoiceCardList from '@/Pages/Invoices/Components/InvoiceCardList.vue';
import InvoiceDrawer from '@/Pages/Invoices/Components/InvoiceDrawer.vue';
import InvoiceFilters from '@/Pages/Invoices/Components/InvoiceFilters.vue';
import InvoiceRowActions from '@/Pages/Invoices/Components/InvoiceRowActions.vue';
import InvoiceStatusSelect from '@/Pages/Invoices/Components/InvoiceStatusSelect.vue';
import { INVOICE_FILTERS, daysLate, invoiceGroup, matchesSearch, type InvoiceFilter } from '@/Pages/Invoices/Utils/invoiceFilters';
import { formatAmount, formatDate } from '@/utils/formatters';
import type { InvoiceData, InvoiceStatusData, RecipientData, CurrencyData, VatTypeData } from '@/types';

const { t } = useI18n();

const props = defineProps<{
    invoices: InvoiceData[]
    invoice_statuses: InvoiceStatusData[]
    recipients: RecipientData[]
    currencies: CurrencyData[]
    vat_types: VatTypeData[]
    suggested_number: string
    default_currency_id?: number | null
    editing_invoice?: InvoiceData | null
    creating?: boolean
    /** Client just created from the invoice panel. */
    preselected_recipient?: RecipientData | null
}>();

// The dashboard links here with ?status=overdue or ?new=1.
const query = new URLSearchParams(window.location.search);
const requestedFilter = query.get('status') as InvoiceFilter | null;

const filter = ref<InvoiceFilter>(requestedFilter && INVOICE_FILTERS.includes(requestedFilter) ? requestedFilter : 'all');
const search = ref('');

const filtered = computed(() =>
    props.invoices.filter((invoice) =>
        (filter.value === 'all' || invoiceGroup(invoice) === filter.value)
        && matchesSearch(search.value, [invoice.number, invoice.recipient_name]),
    ),
);

const currencySymbol = computed(() => props.currencies.find(({ id }) => id === props.default_currency_id)?.symbol ?? '€');

const showDrawer = ref(!!props.editing_invoice || !!props.creating || query.has('new'));
const editingInvoice = ref<InvoiceData | null>(props.editing_invoice ?? null);

// Remounts the form on every opening, so it never shows values from the previous one.
const drawerKey = ref(0);

const createdRecipient = ref<RecipientData | null>(props.preselected_recipient ?? null);
// By the ID: a reload of the page brings the same client as a new object and would replace the one picked since.
watch(() => props.preselected_recipient?.id, () => { createdRecipient.value = props.preselected_recipient ?? null; });

function openCreate() {
    createdRecipient.value = null;
    editingInvoice.value = null;
    drawerKey.value++;
    showDrawer.value = true;
}

function openEdit(invoice: InvoiceData) {
    createdRecipient.value = null;
    editingInvoice.value = invoice;
    drawerKey.value++;
    showDrawer.value = true;
}

function resetFilters() {
    filter.value = 'all';
    search.value = '';
}
</script>
