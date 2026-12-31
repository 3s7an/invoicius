<script setup lang="ts">
import '../../css/guest.css';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useGuestMotion } from '@/composables/useGuestMotion';
import ChatDemo from '@/Components/Guest/ChatDemo.vue';
import CtaBand from '@/Components/Guest/CtaBand.vue';
import FaqSection from '@/Components/Guest/FaqSection.vue';
import GuestFooter from '@/Components/Guest/GuestFooter.vue';
import GuestHero from '@/Components/Guest/GuestHero.vue';
import GuestNav from '@/Components/Guest/GuestNav.vue';
import ConnectGuide from './Ai/Components/ConnectGuide.vue';
import PromptList from './Ai/Components/PromptList.vue';
import SafetyList from './Ai/Components/SafetyList.vue';
import { CLAUDE_CONNECTORS_HELP_URL } from './Ai/Utils/claude';
import type { GuestPageProps } from '@/types/inertia';

defineProps<{
    mcp_url: string
}>();

const { t, locale } = useI18n();
const page = usePage<GuestPageProps>();

const root = ref<HTMLElement | null>(null);

useGuestMotion(root);

const signedIn = computed(() => page.props.auth.user !== null);

const QUESTIONS = ['plan', 'mobile', 'trouble', 'others'] as const;

const questions = computed(() => QUESTIONS.map((key) => ({
    key,
    question: t(`ai.faq.items.${key}.q`),
    answer: t(`ai.faq.items.${key}.a`),
    link: key === 'plan' ? { href: CLAUDE_CONNECTORS_HELP_URL, label: t('ai.faq.planLink') } : undefined,
})));

const cta = computed(() => signedIn.value
    ? {
        title: t('ai.cta.userTitle'),
        description: t('ai.cta.userDescription'),
        primary: { href: route('dashboard'), label: t('welcome.nav.backToApp') },
        secondary: { href: route('profile.edit'), label: t('ai.cta.connectedApps') },
    }
    : {
        title: t('ai.cta.title'),
        description: t('ai.cta.description'),
        primary: { href: route('register'), label: t('welcome.cta.register') },
        secondary: { href: route('login'), label: t('welcome.cta.login') },
    });
</script>

<template>
    <Head :title="t('ai.headTitle')">
        <meta head-key="description" name="description" :content="t('ai.metaDescription')">
    </Head>

    <!-- Keyed by language: split headings cannot be patched in place. -->
    <div :key="locale" ref="root" class="guest">
        <GuestNav />

        <main>
            <GuestHero
                class="ai-hero"
                :eyebrow="t('ai.hero.eyebrow')"
                :title="t('ai.hero.title')"
                :subtitle="t('ai.hero.subtitle')"
                :note="t('ai.hero.note')"
            >
                <template #actions>
                    <a href="#guide" class="g-pill g-pill--dark">
                        {{ t('ai.hero.guide') }}
                        <i class="pi pi-arrow-down" aria-hidden="true" />
                    </a>
                    <Link v-if="!signedIn" :href="route('register')" class="g-pill g-pill--line">
                        {{ t('welcome.nav.register') }}
                    </Link>
                </template>

                <ChatDemo class="hero-chat" :duration="900" />
            </GuestHero>

            <ConnectGuide :url="mcp_url" />
            <PromptList />
            <SafetyList />
            <FaqSection :title="t('welcome.faq.title')" :description="t('ai.faq.description')" :items="questions" />
            <CtaBand v-bind="cta" />
        </main>

        <GuestFooter />
    </div>
</template>

<style scoped>
/* hangs over the edge of the green block, like the invoice on the homepage */
.hero-chat {
    align-self: start;
    margin-bottom: -44px;
}
@media (max-width: 960px) {
    /* The chat hangs over less than the invoice, so the pattern behind it is higher. */
    .ai-hero { --pattern-lift: 200px; }
    .hero-chat {
        max-width: 520px;
        margin-inline: auto;
    }
}
@media (max-width: 640px) {
    .hero-chat { margin-inline: -8px; }
}
</style>
