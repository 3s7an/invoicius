<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import ClientAvatar from '@/Components/ClientAvatar.vue';
import { formatAmounts } from '@/utils/formatters';
import RecipientRowActions from './RecipientRowActions.vue';
import { recipientName } from '../Utils/recipientName';
import type { RecipientResource } from '@/types';

const { t } = useI18n();

defineProps<{
    recipients: RecipientResource[]
    currency_symbol: string
}>();

const emit = defineEmits<{ edit: [RecipientResource] }>();
</script>

<template>
    <ul class="divide-y divide-gray-200">
        <li v-for="recipient in recipients" :key="recipient.id" class="flex items-center gap-1 py-3 pl-4 pr-1.5">
            <button type="button" class="flex min-w-0 flex-1 items-center gap-3 rounded-small text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-primary" @click="emit('edit', recipient)">
                <ClientAvatar :name="recipientName(recipient)" />
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-[15px] font-semibold text-gray-900">{{ recipientName(recipient) }}</span>
                    <span v-if="recipient.overdue.length" class="block truncate text-[13px] text-danger">
                        {{ t('recipients.table.overdue', { amount: formatAmounts(recipient.overdue, currency_symbol) }) }}
                    </span>
                    <span v-else-if="recipient.email" class="block truncate text-[13px] text-gray-600">{{ recipient.email }}</span>
                </span>
                <span class="shrink-0 text-[15px] font-bold text-gray-900">{{ formatAmounts(recipient.invoiced.slice(0, 1), currency_symbol) }}
                    <span v-if="recipient.invoiced.length > 1" class="block text-right text-[13px] font-normal text-gray-600">+ {{ formatAmounts(recipient.invoiced.slice(1), currency_symbol) }}</span>
                </span>
            </button>
            <RecipientRowActions :recipient="recipient" @edit="emit('edit', recipient)" />
        </li>
    </ul>
</template>
