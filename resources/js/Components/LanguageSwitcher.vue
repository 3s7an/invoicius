<script setup lang="ts">
import { usePage, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { usePrimeVue } from 'primevue/config';
import { sk } from 'primelocale/js/sk.js';
import { en } from 'primelocale/js/en.js';
import type { AppLocale } from '@/types/inertia';

const PRIME_LOCALES = { sk, en };

const SEGMENTS: { value: AppLocale; label: string; name: string }[] = [
    { value: 'sk', label: 'SK', name: 'Slovenčina' },
    { value: 'en', label: 'EN', name: 'English' },
];

const { locale } = useI18n();
const primevue = usePrimeVue();
const page = usePage();

function setLocale(lang: AppLocale) {
    if (lang === locale.value) return;

    router.post(route('locale.update', lang), {}, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            locale.value = lang;
            primevue.config.locale = PRIME_LOCALES[lang];
            document.documentElement.lang = lang;
        },
    });
}
</script>

<template>
    <div class="lang-seg" role="group" aria-label="Language">
        <button
            v-for="segment in SEGMENTS"
            :key="segment.value"
            type="button"
            :aria-pressed="page.props.locale === segment.value"
            :aria-label="segment.name"
            :title="segment.name"
            @click="setLocale(segment.value)"
        >
            {{ segment.label }}
        </button>
    </div>
</template>

<style scoped>
.lang-seg {
    display: inline-flex;
    padding: 3px;
    border-radius: 999px;
    background: var(--g-tray, var(--color-gray-100));
}
.lang-seg button {
    border: 0;
    background: transparent;
    color: var(--g-muted, #4b5563);
    cursor: pointer;
    font: var(--lang-font, 500 12px/1 var(--font-sans));
    padding: var(--lang-padding, 7px 10px);
    border-radius: 999px;
    transition: background-color 0.15s ease, color 0.15s ease;
}
.lang-seg button[aria-pressed="true"] {
    background: var(--g-surface, #ffffff);
    color: var(--g-ink, #111827);
    box-shadow: 0 1px 2px rgb(17 24 39 / 0.08);
}
</style>
