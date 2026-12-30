<script setup lang="ts">
defineProps<{
    title: string
    description: string
    items: { key: string; question: string; answer: string; link?: { href: string; label: string } }[]
}>();
</script>

<template>
    <section id="faq" class="guest-wrap g-section faq-grid" aria-labelledby="faq-title">
        <div data-head>
            <h2 id="faq-title" class="g-h2" data-reveal="lines">{{ title }}</h2>
            <p class="g-lead faq-intro" data-head-lead>{{ description }}</p>
        </div>

        <div class="faq" data-aos="fade-up">
            <details v-for="(item, index) in items" :key="item.key" :open="index === 0">
                <summary>
                    {{ item.question }}
                    <i class="pi pi-plus" aria-hidden="true" />
                    <i class="pi pi-minus" aria-hidden="true" />
                </summary>
                <p>{{ item.answer }}</p>
                <a v-if="item.link" :href="item.link.href" target="_blank" rel="noopener">{{ item.link.label }}</a>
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
details a {
    display: inline-flex;
    align-items: center;
    min-height: 44px;
    margin: -16px 0 16px;
    font-weight: 600;
    text-decoration: underline;
    text-underline-offset: 3px;
}
details a:hover { color: var(--g-accent); }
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
