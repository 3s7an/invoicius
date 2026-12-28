<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ClientAvatar from '@/Components/ClientAvatar.vue';
import PageHeader from '@/Components/PageHeader.vue';
import SearchInput from '@/Components/SearchInput.vue';
import RecipientCardList from '@/Pages/Recipients/Components/RecipientCardList.vue';
import RecipientFormModal from '@/Pages/Recipients/Components/RecipientFormModal.vue';
import RecipientRowActions from '@/Pages/Recipients/Components/RecipientRowActions.vue';
import { recipientName } from '@/Pages/Recipients/Utils/recipientName';
import { matchesSearch } from '@/Pages/Invoices/Utils/invoiceFilters';
import { formatAmounts } from '@/utils/formatters';
import type { RecipientResource } from '@/types';

const { t } = useI18n();

const props = defineProps<{
    recipients: RecipientResource[]
    currency_symbol: string
    editing_recipient?: RecipientResource | null
    creating?: boolean
    from_first_steps?: boolean
}>();

const search = ref('');
const showModal = ref(!!props.editing_recipient || !!props.creating);
const editingRecipient = ref<RecipientResource | null>(props.editing_recipient ?? null);

const filtered = computed(() =>
    props.recipients.filter((recipient) =>
        matchesSearch(search.value, [recipient.company_name, recipient.name, recipient.email, recipient.ico]),
    ),
);

// Remounts the form on every opening, so it never shows values from the previous one.
const modalKey = ref(0);

function openCreate() {
    modalKey.value++;
    editingRecipient.value = null;
    showModal.value = true;
}

function openEdit(recipient: RecipientResource) {
    modalKey.value++;
    editingRecipient.value = recipient;
    showModal.value = true;
}
</script>

<template>
    <Head :title="t('recipients.pageTitle')" />

    <AuthenticatedLayout>
        <PageHeader :title="t('recipients.pageTitle')">
            <template #subtitle>{{ t('recipients.totalCount', recipients.length) }}</template>
            <template #actions>
                <button type="button" class="btn btn-primary" @click="openCreate">
                    <i class="pi pi-plus text-xs" aria-hidden="true" />
                    {{ t('recipients.newClient') }}
                </button>
            </template>
        </PageHeader>

        <div class="space-y-4">
            <SearchInput v-if="recipients.length" v-model="search" :placeholder="t('recipients.searchPlaceholder')" />

            <div class="card overflow-hidden">
                <EmptyState
                    v-if="recipients.length === 0"
                    helper="invoice_report"
                    :title="t('recipients.empty.title')"
                    :text="t('recipients.empty.text')"
                >
                    <button type="button" class="btn btn-primary" @click="openCreate">{{ t('recipients.empty.button') }}</button>
                </EmptyState>

                <EmptyState v-else-if="filtered.length === 0" :title="t('common.nothingFound', { query: search })">
                    <button type="button" class="btn btn-secondary" @click="search = ''">{{ t('common.clearSearch') }}</button>
                </EmptyState>

                <template v-else>
                    <RecipientCardList class="lg:hidden" :recipients="filtered" :currency_symbol="currency_symbol" @edit="openEdit" />

                    <table class="app-table hidden table-fixed lg:table">
                        <thead>
                            <tr>
                                <th>{{ t('recipients.table.client') }}</th>
                                <th class="w-[16%] xl:w-[13%]">{{ t('recipients.table.ico') }}</th>
                                <th class="hidden w-[17%] xl:table-cell">{{ t('recipients.table.city') }}</th>
                                <th class="w-[10%] !text-right">{{ t('recipients.table.invoices') }}</th>
                                <th class="w-[24%] !text-right xl:w-[22%]">{{ t('recipients.table.invoiced') }}</th>
                                <th class="w-[84px]"><span class="sr-only">{{ t('common.actions') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="recipient in filtered" :key="recipient.id" class="cursor-pointer" @click="openEdit(recipient)">
                                <td>
                                    <div class="flex items-center gap-3">
                                        <ClientAvatar :name="recipientName(recipient)" />
                                        <div class="min-w-0">
                                            <button
                                                type="button"
                                                class="block max-w-full truncate rounded-check text-left font-semibold text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                                :title="recipientName(recipient)"
                                                @click.stop="openEdit(recipient)"
                                            >
                                                {{ recipientName(recipient) }}
                                            </button>
                                            <p v-if="recipient.email" class="truncate text-[13px] text-gray-600">{{ recipient.email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap">{{ recipient.ico || '—' }}</td>
                                <td class="hidden truncate xl:table-cell">{{ recipient.city || '—' }}</td>
                                <td class="text-right tabular-nums">{{ recipient.invoice_count }}</td>
                                <td class="whitespace-nowrap text-right tabular-nums">
                                    <span class="font-bold text-gray-900">{{ formatAmounts(recipient.invoiced.slice(0, 1), currency_symbol) }}</span>
                                    <p v-if="recipient.invoiced.length > 1" class="text-[13px] text-gray-600">+ {{ formatAmounts(recipient.invoiced.slice(1), currency_symbol) }}</p>
                                    <p v-if="recipient.overdue.length" class="text-[13px] text-danger">
                                        {{ t('recipients.table.overdue', { amount: formatAmounts(recipient.overdue, currency_symbol) }) }}
                                    </p>
                                </td>
                                <td><RecipientRowActions :recipient="recipient" @edit="openEdit(recipient)" /></td>
                            </tr>
                        </tbody>
                    </table>
                </template>
            </div>
        </div>
    </AuthenticatedLayout>

    <RecipientFormModal
        :key="modalKey"
        :show="showModal"
        :recipient="editingRecipient"
        :from-first-steps="from_first_steps && modalKey === 0"
        @close="showModal = false"
    />
</template>
