<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import FaqSection from '@/Components/Guest/FaqSection.vue';

const { t } = useI18n();

const QUESTIONS = ['vat', 'content', 'overdue', 'languages'] as const;

const items = computed(() => QUESTIONS.map((key) => ({
    key,
    question: t(`welcome.faq.items.${key}.q`),
    answer: t(`welcome.faq.items.${key}.a`),
})));
</script>

<template>
    <FaqSection :title="t('welcome.faq.title')" :description="t('welcome.faq.description')" :items="items" />
</template>
