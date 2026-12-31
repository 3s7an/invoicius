<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import { INVOICE_DESIGNS } from '@/Pages/Profile/Utils/invoiceDesigns';

const { t } = useI18n();
</script>

<template>
    <section class="designs" aria-labelledby="designs-title">
        <div class="guest-wrap g-section">
            <div class="g-head" data-head>
                <h2 id="designs-title" class="g-h2" data-reveal="lines">{{ t('welcome.designs.title') }}</h2>
                <p class="g-lead" data-head-lead>{{ t('welcome.designs.description') }}</p>
            </div>

            <ul data-stagger>
                <li v-for="design in INVOICE_DESIGNS" :key="design" data-stagger-item>
                    <img :src="`/images/invoice-designs/${design}.webp`" alt="" width="560" height="792" loading="lazy">
                    {{ t(`profile.invoiceDesign.options.${design}`) }}
                </li>
            </ul>
        </div>
    </section>
</template>

<style scoped>
.designs {
    --g-muted: var(--g-on-dark);
    background: var(--g-forest);
    color: #ffffff;
}
ul {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 24px;
    margin: 64px 0 0;
    padding: 0;
    list-style: none;
}
li {
    font-size: 18px;
    font-weight: 600;
}
img {
    width: 100%;
    height: auto;
    margin-bottom: 14px;
    border: 2px solid #ffffff;
    border-radius: 8px;
    background: #ffffff;
}
@media (max-width: 1160px) {
    ul {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 36px 24px;
    }
}
@media (max-width: 640px) {
    ul {
        grid-template-columns: 1fr 1fr;
        gap: 28px 14px;
        margin-top: 36px;
    }
    li { font-size: 16px; }
}
</style>
