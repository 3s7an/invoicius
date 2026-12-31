<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import { useCopy } from '@/composables/useCopy';

defineProps<{
    text: string
    /** What is copied, for screen readers. */
    subject: string
}>();

const { t } = useI18n();
const { status, copy } = useCopy();

const ICONS = { idle: 'pi-copy', copied: 'pi-check', failed: 'pi-times' } as const;
</script>

<template>
    <button type="button" class="copy" @click="copy(text)">
        <i class="pi" :class="ICONS[status]" aria-hidden="true" />
        <span aria-live="polite">{{ t(`copy.${status}`) }}</span>
        <span class="sr-only">{{ subject }}</span>
    </button>
</template>

<style scoped>
.copy {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-width: 164px; /* the label changes, the button does not jump */
    min-height: 44px;
    padding: 0 18px;
    border: 2px solid var(--g-accent);
    border-radius: var(--radius-btn);
    background: transparent;
    color: var(--g-accent);
    font: 600 15px/1 var(--g-font);
    white-space: nowrap;
    cursor: pointer;
    transition: background-color 0.2s ease, color 0.2s ease;
}
.copy:hover {
    background: var(--g-accent);
    color: #ffffff;
}
</style>
