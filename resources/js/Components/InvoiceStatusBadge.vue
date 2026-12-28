<script setup lang="ts">
import { invoiceStatusLabel } from '@/Pages/Invoices/Utils/helpers';

defineProps<{ code: string }>();
</script>

<template>
    <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-0.5 text-[13px] font-semibold" :class="`invoice-status invoice-status--${code}`">
        {{ invoiceStatusLabel(code) }}
    </span>
</template>
