<script setup lang="ts">
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const FACTS = ['data', 'password', 'changes', 'disconnect', 'processing'] as const;
</script>

<template>
    <section class="safety" aria-labelledby="safety-title">
        <div class="guest-wrap g-section safety-grid">
            <div data-head>
                <h2 id="safety-title" class="g-h2" data-reveal="lines">{{ t('ai.safety.title') }}</h2>
                <p class="g-lead safety-lead" data-head-lead>{{ t('ai.safety.description') }}</p>
            </div>

            <dl data-aos="fade-up">
                <div v-for="key in FACTS" :key="key">
                    <dt>{{ t(`ai.safety.items.${key}.title`) }}</dt>
                    <dd>{{ t(`ai.safety.items.${key}.text`) }}</dd>
                </div>
            </dl>
        </div>
    </section>
</template>

<style scoped>
.safety {
    --g-muted: var(--g-on-dark);
    background: var(--g-forest);
    color: #ffffff;
}
.safety-grid {
    display: grid;
    grid-template-columns: minmax(0, 480fr) minmax(0, 760fr);
    gap: clamp(40px, 7.2vw, 104px);
}
.safety-lead { margin-top: 18px; }
dl { margin: 0; }
dl > div {
    display: grid;
    grid-template-columns: minmax(0, 260px) minmax(0, 1fr);
    gap: 8px 32px;
    padding-block: 24px;
    border-top: 2px dashed #3f7362;
}
dl > div:last-child { border-bottom: 2px dashed #3f7362; }
dt {
    font-size: 21px;
    font-weight: 700;
    line-height: 1.3;
    letter-spacing: -0.015em;
}
dd {
    margin: 0;
    color: var(--g-muted);
    font-size: 17px;
    text-wrap: pretty;
}
@media (max-width: 1160px) {
    dl > div { grid-template-columns: minmax(0, 1fr); }
}
@media (max-width: 960px) {
    .safety-grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 32px;
    }
}
@media (max-width: 640px) {
    dl > div { padding-block: 20px; }
    dt { font-size: 19px; }
    dd { font-size: 16px; }
}
</style>
