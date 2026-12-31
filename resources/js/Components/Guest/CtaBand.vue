<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import PaperSlip from '@/Components/Guest/PaperSlip.vue';

/** The green closing block; its paper hangs into the footer. */
defineProps<{
    title: string
    description: string
    primary: { href: string; label: string }
    secondary: { href: string; label: string }
}>();
</script>

<template>
    <section class="cta" aria-labelledby="cta-title">
        <h2 id="cta-title" data-reveal="lines">{{ title }}</h2>

        <PaperSlip class="cta-slip">
            <p>{{ description }}</p>
            <Link :href="primary.href" class="g-pill g-pill--block cta-button">
                {{ primary.label }}
                <i class="pi pi-arrow-right" aria-hidden="true" />
            </Link>
            <Link :href="secondary.href" class="cta-link">
                {{ secondary.label }}
            </Link>
        </PaperSlip>
    </section>
</template>

<style scoped>
.cta {
    display: flow-root;
    position: relative;
    z-index: 1;
    padding: 88px var(--g-pad) 0;
    background: var(--g-green);
}
h2 {
    margin-bottom: 40px;
    color: var(--g-dark);
    font-size: min(120px, 8.33vw);
    font-weight: 700;
    line-height: 1;
    letter-spacing: -0.05em;
    text-align: center;
}
.cta-slip {
    --slip-over: 48px;
    --slip-padding: 52px 48px 84px;
    max-width: 600px;
    margin: 0 auto -84px; /* hangs into the footer, both links stay on the green */
    text-align: center;
}
p {
    margin-bottom: 28px;
    font-size: 20px;
    font-weight: 500;
    text-wrap: balance;
}
.cta-button {
    height: 72px;
    font-size: 20px;
}
.cta-link {
    display: inline-flex;
    align-items: center;
    min-height: 44px;
    margin-top: 10px;
    padding: 0 16px;
    font-weight: 600;
    text-decoration: underline;
    text-underline-offset: 5px;
}
.cta-link:hover { color: var(--g-accent); }
@media (max-width: 640px) {
    .cta { padding: 72px 12px 0; }
    h2 {
        margin: 0 8px 32px;
        font-size: 13.3vw;
        letter-spacing: -0.04em;
        text-wrap: balance;
    }
    .cta-slip {
        --slip-over: 16px;
        --slip-padding: 40px 22px 72px;
        margin-bottom: -76px;
    }
    p {
        margin-bottom: 22px;
        font-size: 17px;
    }
    .cta-button {
        height: 64px;
        font-size: 18px;
    }
}
</style>
