<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import StepCards from '@/Components/Guest/StepCards.vue';

const { t } = useI18n();

const STEPS = ['profile', 'client', 'invoice', 'automation'] as const;

const steps = computed(() => STEPS.map((key) => ({
    key,
    title: t(`welcome.steps.items.${key}.title`),
    text: t(`welcome.steps.items.${key}.text`),
})));
</script>

<template>
    <section id="steps" class="steps" aria-labelledby="steps-title">
        <div class="guest-wrap g-section">
            <div class="g-head" data-head>
                <h2 id="steps-title" class="g-h2" data-reveal="lines">{{ t('welcome.steps.title') }}</h2>
                <p class="g-lead" data-head-lead>{{ t('welcome.steps.description') }}</p>
            </div>

            <StepCards :steps="steps" />
        </div>
    </section>
</template>

<style scoped>
.steps { background: var(--g-soft); }
</style>
