<script setup lang="ts">
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const SWAPS = ['clients', 'vat', 'payment', 'recurring', 'overdue'] as const;
</script>

<template>
    <section class="swap" aria-labelledby="swap-title">
        <div class="guest-wrap g-section">
            <div class="g-head" data-head>
                <h2 id="swap-title" class="g-h2" data-reveal="lines">{{ t('welcome.swap.title') }}</h2>
                <p class="g-lead" data-head-lead>{{ t('welcome.swap.description') }}</p>
            </div>

            <ul data-aos="fade-up">
                <li v-for="key in SWAPS" :key="key">
                    <p class="was">
                        <span class="sr-only">{{ t('welcome.swap.was') }}:</span>
                        <i class="pi pi-times" aria-hidden="true" />{{ t(`welcome.swap.items.${key}.was`) }}
                    </p>
                    <p class="now">
                        <span class="sr-only">{{ t('welcome.swap.now') }}:</span>
                        <i class="pi pi-check" aria-hidden="true" />{{ t(`welcome.swap.items.${key}.now`) }}
                    </p>
                </li>
            </ul>
        </div>
    </section>
</template>

<style scoped>
.swap { background: var(--g-soft); }
/* A green receipt runs behind the right column, torn at both ends. */
ul {
    --paper: min(700px, 50vw);
    position: relative;
    margin: 64px 0 0;
    padding: 18px 0;
    list-style: none;
}
ul::before {
    content: "";
    position: absolute;
    inset: 0 0 0 auto;
    width: var(--paper);
    background:
        conic-gradient(from 135deg at 50% 0, var(--g-green) 90deg, transparent 90.5deg) 0 0 / 36px 18px round no-repeat,
        conic-gradient(from -45deg at 50% 100%, var(--g-green) 90deg, transparent 90.5deg) 0 100% / 36px 18px round no-repeat,
        linear-gradient(var(--g-green), var(--g-green)) 0 17.5px / 100% calc(100% - 35px) no-repeat;
}
li {
    position: relative;
    display: grid;
    grid-template-columns: minmax(0, 1fr) var(--paper);
    min-height: 92px;
}
p {
    display: flex;
    align-items: center;
    text-wrap: balance;
}
i {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 28px;
    height: 28px;
    border-radius: 999px;
    font-size: 12px;
}
.was {
    gap: 16px;
    padding: 12px 48px 12px 0;
    color: var(--g-muted);
    font-size: 18px;
}
.was i {
    background: var(--status-overdue-soft);
    color: var(--color-danger);
}
.now {
    gap: 18px;
    margin-inline: 40px;
    padding-block: 12px;
    color: var(--g-dark);
    font-size: 21px;
    font-weight: 600;
    line-height: 1.35;
}
.now i {
    background: var(--g-dark);
    color: var(--g-green);
}
li + li .was { border-top: 2px dashed var(--g-dash); }
li + li .now { border-top: 2px dashed #0f7a5a; }

@media (max-width: 960px) {
    .swap { padding-top: 244px; } /* the invoice from the hero hangs in here */
    .was { padding-right: 20px; }
    .now { margin-inline: 22px; }
}
@media (max-width: 640px) {
    ul {
        margin-top: 24px;
        padding: 0;
    }
    ul::before { display: none; }
    li {
        display: block;
        min-height: 0;
        padding: 18px 0;
    }
    li + li { border-top: 2px dashed var(--g-dash); }
    li + li .was,
    li + li .now { border: 0; }
    p { align-items: flex-start; }
    .was {
        gap: 12px;
        padding: 0;
        font-size: 16px;
        line-height: 28px;
    }
    .now {
        gap: 12px;
        margin: 10px 0 0;
        padding: 0;
        font-size: 18px;
        line-height: 28px;
    }
}
</style>
