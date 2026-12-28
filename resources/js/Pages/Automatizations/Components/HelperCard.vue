<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppMenu, { type AppMenuItem } from '@/Components/AppMenu.vue';
import HelperAvatar from '@/Components/HelperAvatar.vue';
import ToggleSwitch from '@/Components/ToggleSwitch.vue';
import { itemsTotal } from '@/Pages/Invoices/Utils/invoiceTotals';
import { recipientName } from '@/Pages/Recipients/Utils/recipientName';
import { formatAmount, formatDate } from '@/utils/formatters';
import { useAutomatizationActions } from '../Composables/automatizationActions';
import { AutomatizationType } from '../Utils/automatizationTypes';
import type { Automatization, AutomatizationTypeOption } from '../Utils/types';
import type { AutomatizationTypeValue, VatTypeResource } from '@/types';

const { t } = useI18n();
const { toggleActive, confirmDelete } = useAutomatizationActions();

const props = defineProps<{
    helper: AutomatizationTypeOption
    automatizations: Automatization[]
    vatTypes: VatTypeResource[]
    currencySymbol: string
    /** Takes the whole row: the helper on the left, its tasks on the right. */
    wide?: boolean
}>();

const emit = defineEmits<{
    add: []
    edit: [Automatization]
}>();

const COLORS: Record<AutomatizationTypeValue, string> = {
    invoice_auto_gen: '#d3f3e2',
    invoice_due_reminder: '#fdebb3',
    invoice_report: '#dbeafe',
};

const isAutoGen = computed(() => props.helper.value === AutomatizationType.InvoiceAutoGen);

const tasks = computed(() => props.automatizations.map((automatization) => ({
    automatization,
    title: taskTitle(automatization),
    amount: isAutoGen.value ? `${formatAmount(itemsTotal(automatization.items ?? [], props.vatTypes))} ${props.currencySymbol}` : null,
    detail: taskDetail(automatization),
})));

function taskTitle(automatization: Automatization): string {
    if (props.helper.uses_daily_schedule) return t('automatizations.tasks.daily');
    if (!isAutoGen.value) return t('automatizations.tasks.report');

    return automatization.recipient ? recipientName(automatization.recipient) : '—';
}

function taskDetail(automatization: Automatization): string {
    if (!automatization.is_active) return t('automatizations.tasks.paused');
    if (props.helper.uses_daily_schedule) return t('automatizations.tasks.dailyHint');
    if (!automatization.date_trigger) return '';

    return t(
        isAutoGen.value ? 'automatizations.tasks.nextInvoice' : 'automatizations.tasks.nextReport',
        { date: formatDate(automatization.date_trigger) },
    );
}

function menuItems(automatization: Automatization): AppMenuItem[] {
    const remove: AppMenuItem = { label: t('common.delete'), icon: 'trash', danger: true, action: () => confirmDelete(automatization) };
    if (props.helper.uses_daily_schedule) return [remove];

    return [{ label: t('common.edit'), icon: 'pencil', action: () => emit('edit', automatization) }, remove];
}
</script>

<template>
    <section class="card flex flex-col overflow-hidden" :class="{ 'xl:grid xl:grid-cols-[320px_minmax(0,1fr)]': wide }">
        <header class="flex items-center gap-4 p-5" :class="{ 'xl:flex-col xl:items-start xl:p-6': wide }" :style="{ background: COLORS[helper.value] }">
            <HelperAvatar :type="helper.value" class="h-[72px] w-[72px] ring-4 ring-white/60" :class="{ 'xl:h-24 xl:w-24': wide }" />
            <div class="min-w-0">
                <h2 class="text-xl font-bold leading-snug text-gray-900">{{ helper.label }}</h2>
                <p class="mt-0.5 text-sm text-gray-800">{{ helper.description }}</p>
            </div>
        </header>

        <div class="divide-y divide-gray-200 px-5 py-1.5" :class="{ 'xl:px-6': wide }">
            <div v-for="task in tasks" :key="task.automatization.id" class="flex min-h-[68px] items-center gap-1 py-2.5">
                <div class="min-w-0 flex-1 pr-2">
                    <p class="truncate text-[15px] font-semibold text-gray-900" :title="task.title">{{ task.title }}</p>
                    <p class="text-[13px] text-gray-600">{{ task.detail }}</p>
                </div>
                <p v-if="task.amount" class="mr-3 hidden shrink-0 text-[15px] font-bold text-gray-900 sm:block">{{ task.amount }}</p>
                <ToggleSwitch
                    class="mr-1"
                    :checked="task.automatization.is_active"
                    :label="t('automatizations.tasks.toggle', { label: `${helper.label}, ${task.title}` })"
                    @toggle="toggleActive(task.automatization)"
                />
                <AppMenu v-slot="{ toggle, open }" :items="menuItems(task.automatization)">
                    <button
                        type="button"
                        class="icon-button"
                        :title="t('common.moreActions')"
                        :aria-label="`${t('common.moreActions')}: ${task.title}`"
                        aria-haspopup="menu"
                        :aria-expanded="open"
                        @click="toggle"
                    >
                        <i class="pi pi-ellipsis-v" aria-hidden="true" />
                    </button>
                </AppMenu>
            </div>

            <div v-if="isAutoGen || tasks.length === 0" class="flex min-h-[60px] items-center">
                <button type="button" class="btn-text inline-flex h-9 items-center gap-2" @click="emit('add')">
                    <i class="pi pi-plus text-xs" aria-hidden="true" />
                    {{ isAutoGen ? t('automatizations.tasks.addClient') : t('automatizations.tasks.turnOn') }}
                </button>
            </div>
        </div>
    </section>
</template>
