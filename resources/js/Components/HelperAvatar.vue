<script setup lang="ts">
import invoiceAutoGen from '@/assets/helpers/invoice-auto-gen.svg';
import invoiceReport from '@/assets/helpers/invoice-report.svg';
import invoiceDueReminder from '@/assets/helpers/invoice-due-reminder.svg';
import type { AutomatizationTypeValue } from '@/types';

defineProps<{ type: AutomatizationTypeValue }>();

const AVATARS: Record<AutomatizationTypeValue, string> = {
    invoice_auto_gen: invoiceAutoGen,
    invoice_report: invoiceReport,
    invoice_due_reminder: invoiceDueReminder,
};
</script>

<template>
    <!-- Decorative: the helper's name is always written next to it. -->
    <img :src="AVATARS[type]" alt="" class="shrink-0 rounded-full">
</template>
