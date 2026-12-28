<script setup lang="ts">
import { onMounted, ref } from 'vue';
import DatePicker from 'primevue/datepicker';
import { toYMD, ymdToDate } from '@/Pages/Invoices/Utils/helpers';

/** Date as Y-m-d; empty string when nothing is chosen. */
const model = defineModel<string>({ required: true });

defineProps<{ inputId: string }>();

// The calendar has to stay inside an open <dialog>, see AppSelect.
const picker = ref<{ $el: HTMLElement; overlay?: HTMLElement | null } | null>(null);
const appendTo = ref<string | HTMLElement>('body');

/** From the input the arrow goes to the chosen day; PrimeVue would start at the first one in the grid. */
function focusChosenDay(event: Event): void {
    const day = picker.value?.overlay?.querySelector<HTMLElement>('.p-datepicker-day-selected, .p-datepicker-today .p-datepicker-day');
    if (!day || !(event.target instanceof HTMLInputElement)) return;

    event.preventDefault();
    event.stopPropagation();
    // PrimeVue makes only one day focusable, not always the chosen one.
    picker.value?.overlay?.querySelectorAll<HTMLElement>('.p-datepicker-day').forEach((cell: HTMLElement) => { cell.tabIndex = -1; });
    day.tabIndex = 0;
    day.focus();
}

onMounted(() => {
    appendTo.value = picker.value?.$el.closest('dialog') ?? 'body';
});
</script>

<template>
    <DatePicker
        ref="picker"
        :input-id="inputId"
        :model-value="ymdToDate(model)"
        :append-to="appendTo"
        date-format="dd.mm.yy"
        show-icon
        icon-display="input"
        fluid
        @keydown.down.capture="focusChosenDay"
        @update:model-value="(date: unknown) => { model = date instanceof Date ? toYMD(date) : '' }"
    />
</template>
