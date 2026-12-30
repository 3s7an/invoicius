<script setup lang="ts">
import '../../css/guest.css';
import { Head, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useGuestMotion } from '@/composables/useGuestMotion';
import CtaBand from '@/Components/Guest/CtaBand.vue';
import GuestFooter from '@/Components/Guest/GuestFooter.vue';
import GuestNav from '@/Components/Guest/GuestNav.vue';
import AppPreview from './Welcome/Components/AppPreview.vue';
import AiTeaser from './Welcome/Components/AiTeaser.vue';
import DesignGallery from './Welcome/Components/DesignGallery.vue';
import FaqList from './Welcome/Components/FaqList.vue';
import FeatureList from './Welcome/Components/FeatureList.vue';
import HelperShowcase from './Welcome/Components/HelperShowcase.vue';
import HeroBanner from './Welcome/Components/HeroBanner.vue';
import StepList from './Welcome/Components/StepList.vue';
import SwapList from './Welcome/Components/SwapList.vue';
import type { GuestPageProps } from '@/types/inertia';

const { t, locale } = useI18n();
const page = usePage<GuestPageProps>();

const root = ref<HTMLElement | null>(null);

useGuestMotion(root);
</script>

<template>
    <Head :title="t('welcome.headTitle')" />

    <!-- Keyed by language: split headings cannot be patched in place. -->
    <div :key="locale" ref="root" class="guest">
        <GuestNav />

        <main>
            <HeroBanner />
            <AppPreview />
            <SwapList />
            <FeatureList />
            <DesignGallery />
            <HelperShowcase />
            <AiTeaser v-if="page.props.mcp_enabled" />
            <StepList />
            <FaqList />
            <CtaBand
                :title="t('welcome.cta.title')"
                :description="t('welcome.cta.description')"
                :primary="{ href: route('register'), label: t('welcome.cta.register') }"
                :secondary="{ href: route('login'), label: t('welcome.cta.login') }"
            />
        </main>

        <GuestFooter />
    </div>
</template>
