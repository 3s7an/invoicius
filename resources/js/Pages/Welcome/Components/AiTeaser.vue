<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import ChatDemo from '@/Components/Guest/ChatDemo.vue';

const { t } = useI18n();
</script>

<template>
    <section class="guest-wrap g-section teaser" aria-labelledby="ai-title">
        <div class="teaser-text" data-head>
            <h2 id="ai-title" class="g-h2" data-reveal="lines">{{ t('welcome.ai.title') }}</h2>
            <p class="g-lead teaser-lead" data-head-lead>{{ t('welcome.ai.description') }}</p>
            <Link :href="route('ai')" class="g-pill teaser-link">
                {{ t('welcome.ai.link') }}
                <i class="pi pi-arrow-right" aria-hidden="true" />
            </Link>
        </div>

        <ChatDemo data-aos="fade-up" />
    </section>
</template>

<style scoped>
.teaser {
    display: grid;
    grid-template-columns: minmax(0, 560px) minmax(0, 1fr);
    gap: clamp(40px, 7.2vw, 104px);
    align-items: center;
}
/* The text comes first for reading and on small screens, on wide ones it is on the right. */
.teaser-text { order: 1; }
.teaser-lead { margin-top: 22px; }
.teaser-link { margin-top: 32px; }
@media (max-width: 960px) {
    .teaser {
        grid-template-columns: minmax(0, 1fr);
        gap: 40px;
    }
    .teaser-text { order: 0; }
}
@media (max-width: 640px) {
    .teaser-link { width: 100%; }
}
</style>
