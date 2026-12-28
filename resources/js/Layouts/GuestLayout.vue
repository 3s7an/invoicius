<script setup lang="ts">
import '../../css/guest.css';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useGuestMotion } from '@/composables/useGuestMotion';
import BrandMark from '@/Components/BrandMark.vue';
import GuestBrand from '@/Components/Guest/GuestBrand.vue';
import PaperSlip from '@/Components/Guest/PaperSlip.vue';
import LanguageSwitcher from '@/Components/LanguageSwitcher.vue';

const { locale } = useI18n();

defineProps<{
    title: string
    cardTitle: string
    lead?: string
    /** On wide screens a two-word title stands on both sides of the card. */
    splitTitle?: boolean
}>();

const root = ref<HTMLElement | null>(null);

useGuestMotion(root);
</script>

<template>
    <!-- Keyed by language, so the entrance motion starts on fresh elements. -->
    <div :key="locale" ref="root" class="guest auth" :class="{ 'auth--split': splitTitle }">
        <header class="guest-wrap top">
            <GuestBrand />
            <LanguageSwitcher />
        </header>

        <main class="guest-wrap">
            <div class="intro" data-intro>
                <h1><span v-for="word in title.split(' ')" :key="word">{{ word }}{{ ' ' }}</span></h1>
                <p v-if="lead">{{ lead }}</p>
            </div>

            <PaperSlip class="auth-card" data-aos="fade-up">
                <section :aria-label="cardTitle">
                    <div class="card-head">
                        <h2>{{ cardTitle }}</h2>
                        <BrandMark class="card-mark" />
                    </div>

                    <slot />

                    <p v-if="$slots.footer" class="switch">
                        <slot name="footer" />
                    </p>
                </section>
            </PaperSlip>
        </main>
    </div>
</template>

<style scoped>
.auth {
    --lang-font: 600 14px/1 var(--font-sans);
    --lang-padding: 12px 11px;
    background: var(--g-green);
    color: var(--g-dark);
}
.top {
    --g-tray: var(--g-green-soft);
    --g-muted: var(--g-dark);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-top: 20px;
}
.auth main {
    position: relative;
    padding-bottom: 48px;
}
.intro {
    max-width: 720px;
    margin: 28px auto 0;
    text-align: center;
}
.intro h1 {
    font-size: 72px;
    font-weight: 700;
    line-height: 1;
    letter-spacing: -0.04em;
    text-wrap: balance;
}
.intro p {
    max-width: 520px;
    margin: 12px auto 0;
    font-size: 19px;
    line-height: 1.45;
    text-wrap: balance;
}
.auth-card {
    --slip-over: 48px;
    --slip-padding: 52px 48px 20px;
    max-width: 600px;
    margin: 28px auto 0;
}
.card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
    padding-bottom: 24px;
    border-bottom: 2px dashed var(--g-dash);
}
.card-head h2 {
    font-size: 28px;
    font-weight: 700;
    line-height: 1.2;
    letter-spacing: -0.015em;
}
.card-mark {
    width: 40px;
    height: 40px;
}
.switch {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: 0 6px;
    margin-top: 24px;
    padding-top: 14px;
    border-top: 2px dashed var(--g-dash);
    color: var(--g-muted);
}
.switch :deep(a) {
    display: inline-flex;
    align-items: center;
    min-height: 44px;
    color: var(--g-ink);
    font-weight: 600;
    text-decoration: underline;
    text-underline-offset: 3px;
}

@media (min-width: 1420px) {
    .auth--split .intro {
        position: absolute;
        inset: 260px var(--g-pad) auto;
        max-width: none;
        margin: 0;
        text-align: left;
    }
    .auth--split .intro h1 {
        display: flex;
        justify-content: space-between;
        margin-inline: -0.03em;
        font-size: 120px;
    }
    /* “Welcome” is a third wider than “Vitajte” and would run under the card. */
    :global(html[lang='en'] .auth--split .intro h1) { font-size: 82px; }
    .auth--split .intro p {
        max-width: 300px;
        margin: 26px 0 0;
    }
    .auth--split .auth-card { margin-top: 84px; }
}
@media (max-width: 640px) {
    .top { padding-top: 12px; }
    .intro {
        margin-top: 32px;
        text-align: left;
    }
    .intro h1 { font-size: clamp(40px, 13vw, 56px); }
    .intro p {
        margin-inline: 0;
        font-size: 16px;
    }
    .auth main { padding-inline: 12px; }
    .intro { padding-inline: 8px; }
    .auth-card {
        --slip-over: 16px;
        --slip-padding: 44px min(22px, 5.6vw) 10px;
    }
    .card-head { display: none; }
}
</style>
