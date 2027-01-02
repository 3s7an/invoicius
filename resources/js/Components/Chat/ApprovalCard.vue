<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { invoiceStatusLabel } from '@/Pages/Invoices/Utils/helpers';
import { formatAmount, formatDate } from '@/utils/formatters';
import { getUnitOptions } from '@/utils/units';
import type { ChatCard, ChatCardField } from '@/types/chat';

const props = defineProps<{
    card: ChatCard
    /** What the user chose, until the server takes it. */
    answer?: boolean
    disabled?: boolean
    sending?: boolean
}>();

const emit = defineEmits<{ answer: [approved: boolean] }>();

const { t, te, locale } = useI18n();

const title = computed(() => t(`chat.card.title.${te(`chat.card.title.${props.card.tool}`) ? props.card.tool : 'other'}`));
const note = computed(() => (te(`chat.card.note.${props.card.tool}`) ? t(`chat.card.note.${props.card.tool}`) : ''));

function fieldLabel(name: string): string {
    return te(`chat.card.fields.${name}`) ? t(`chat.card.fields.${name}`) : name;
}

function fieldValue(field: ChatCardField, value: string | null): string {
    if (!value) return t('chat.card.empty');

    switch (field.name) {
        case 'issue_date':
        case 'due_date':
            return formatDate(value);
        case 'status':
            return invoiceStatusLabel(value);
        case 'design':
            return t(`profile.invoiceDesign.options.${value}`);
        case 'state':
            return /^[A-Z]{2}$/.test(value) ? new Intl.DisplayNames([locale.value], { type: 'region' }).of(value) ?? value : value;
        default:
            return value;
    }
}

const numberFormat = computed(() => new Intl.NumberFormat(locale.value, { maximumFractionDigits: 4 }));
const money = (value: number): string => `${formatAmount(value)}\u00a0${props.card.totals?.currency ?? ''}`;
const unitLabel = (unit: string): string => getUnitOptions().find((option) => option.value === unit)?.label ?? unit;

function vatLabel(code: string | null): string {
    if (!code) return '';
    if (code === 'MIMO') return t('vatType.mimo');
    if (code === 'OSVO') return t('vatType.osvo');
    return t('chat.card.vatRate', { rate: `${code} %` });
}
</script>

<template>
    <section class="card overflow-hidden" :aria-label="title">
        <div class="space-y-3 p-4">
            <h3 class="text-base font-bold text-gray-900">{{ title }}</h3>

            <dl class="space-y-1.5 text-[15px]">
                <div v-for="field in card.fields" :key="field.name" class="flex gap-3">
                    <dt class="w-28 shrink-0 text-gray-600">{{ fieldLabel(field.name) }}</dt>
                    <dd class="min-w-0 flex-1 font-medium text-gray-900 [overflow-wrap:anywhere]">
                        {{ fieldValue(field, field.value) }}
                        <span v-if="field.changed" class="block text-sm font-normal text-gray-600">
                            {{ t('chat.card.from') }}: {{ fieldValue(field, field.previous) }}
                        </span>
                    </dd>
                </div>
            </dl>

            <ul v-if="card.items.length" class="divide-y divide-gray-200 border-t border-gray-200 text-[15px]">
                <li v-for="(item, index) in card.items" :key="index" class="flex items-baseline gap-3 py-2">
                    <div class="min-w-0 flex-1">
                        <div class="font-medium text-gray-900 [overflow-wrap:anywhere]">{{ item.name }}</div>
                        <div class="text-sm text-gray-600">
                            {{ numberFormat.format(item.quantity) }} {{ unitLabel(item.unit) }} × {{ money(item.unitPrice) }}<template v-if="item.vatCode">, {{ vatLabel(item.vatCode) }}</template>
                        </div>
                    </div>
                    <div class="whitespace-nowrap tabular-nums text-gray-900">{{ money(item.totalWithVat) }}</div>
                </li>
            </ul>

            <dl v-if="card.totals" class="space-y-1 border-t border-gray-200 pt-3 text-[15px] tabular-nums">
                <div class="flex justify-between gap-3 text-gray-600">
                    <dt>{{ t('chat.card.withoutVat') }}</dt>
                    <dd class="whitespace-nowrap">{{ money(card.totals.withoutVat) }}</dd>
                </div>
                <div class="flex justify-between gap-3 text-gray-600">
                    <dt>{{ t('chat.card.vat') }}</dt>
                    <dd class="whitespace-nowrap">{{ money(card.totals.vat) }}</dd>
                </div>
                <div class="flex justify-between gap-3 text-lg font-bold text-gray-900">
                    <dt>{{ t('chat.card.total') }}</dt>
                    <dd class="whitespace-nowrap">{{ money(card.totals.total) }}</dd>
                </div>
            </dl>

            <p v-if="card.incompleteProfile" class="rounded-field bg-[var(--status-awaiting-soft)] px-3 py-2 text-sm text-[var(--status-awaiting-text)]">
                {{ t('chat.card.incompleteProfile') }}
            </p>
            <p v-if="card.outdated" class="rounded-field bg-danger-soft px-3 py-2 text-sm text-danger-hover">{{ t('chat.card.outdated') }}</p>
            <p v-else-if="note" class="text-sm text-gray-600">{{ note }}</p>
        </div>

        <div class="border-t border-gray-200 bg-gray-50 px-4 py-3">
            <div v-if="answer === undefined" class="flex gap-2">
                <button v-if="!card.outdated" type="button" class="btn btn-primary flex-1" data-confirm :disabled="disabled" @click="emit('answer', true)">{{ t('chat.card.confirm') }}</button>
                <button type="button" class="btn btn-secondary flex-1" :data-confirm="card.outdated || undefined" :disabled="disabled" @click="emit('answer', false)">{{ t('chat.card.cancel') }}</button>
            </div>
            <p v-else class="flex min-h-11 items-center gap-2 text-[15px] font-semibold text-gray-900" role="status">
                <i class="pi" :class="sending ? 'pi-spin pi-spinner' : answer ? 'pi-check' : 'pi-times'" aria-hidden="true" />
                <span>
                    {{ answer ? t('chat.card.confirmed') : t('chat.card.cancelled') }}
                    <span v-if="!sending" class="block text-sm font-normal text-gray-600">{{ t('chat.card.waitingForOthers') }}</span>
                </span>
            </p>
        </div>
    </section>
</template>
