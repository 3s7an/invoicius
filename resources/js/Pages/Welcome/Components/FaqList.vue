<script setup lang="ts">
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const QUESTIONS = ['vat', 'content', 'overdue', 'languages'] as const;
</script>

<template>
    <section id="faq" class="guest-wrap g-section faq-grid" aria-labelledby="faq-title">
        <div data-head>
            <h2 id="faq-title" class="g-h2" data-reveal="lines">{{ t('welcome.faq.title') }}</h2>
            <p class="g-lead faq-intro" data-head-lead>{{ t('welcome.faq.description') }}</p>
        </div>

        <div class="faq" data-aos="fade-up">
            <details v-for="(key, index) in QUESTIONS" :key="key" :open="index === 0">
                <summary>
                    {{ t(`welcome.faq.items.${key}.q`) }}
                    <i class="pi pi-plus" aria-hidden="true" />
                    <i class="pi pi-minus" aria-hidden="true" />
                </summary>
                <p>{{ t(`welcome.faq.items.${key}.a`) }}</p>
            </details>
        </div>
    </section>
</template>

<style scoped>
.faq-grid {
    display: grid;
    grid-template-columns: minmax(0, 480fr) minmax(0, 760fr);
    gap: clamp(40px, 7.2vw, 104px);
}
.faq-intro {
    max-width: 360px;
    margin-top: 18px;
}
.faq { border-bottom: 2px dashed var(--g-dash); }
details { border-top: 2px dashed var(--g-dash); }
summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    min-height: 84px;
    padding-block: 14px;
    font-size: 23px;
    font-weight: 600;
    line-height: 1.3;
    letter-spacing: -0.015em;
    list-style: none;
    cursor: pointer;
}
summary::-webkit-details-marker { display: none; }
summary:hover { color: var(--g-accent); }
summary i { font-size: 18px; }
details[open] .pi-plus,
details:not([open]) .pi-minus { display: none; }
details p {
    padding: 0 60px 28px 0;
    color: var(--g-muted);
    font-size: 18px;
    line-height: 1.55;
}
@media (max-width: 960px) {
    .faq-grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 32px;
    }
}
@media (max-width: 640px) {
    summary {
        min-height: 68px;
        font-size: 18px;
    }
    details p {
        padding-right: 0;
        font-size: 16px;
    }
}
</style>
