<script setup lang="ts">
import '../../css/guest.css';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useGuestMotion } from '@/composables/useGuestMotion';
import GuestFooter from '@/Components/Guest/GuestFooter.vue';
import GuestNav from '@/Components/Guest/GuestNav.vue';
import AppPreview from './Welcome/Components/AppPreview.vue';
import CtaBand from './Welcome/Components/CtaBand.vue';
import DesignGallery from './Welcome/Components/DesignGallery.vue';
import FaqList from './Welcome/Components/FaqList.vue';
import FeatureList from './Welcome/Components/FeatureList.vue';
import HelperShowcase from './Welcome/Components/HelperShowcase.vue';
import HeroBanner from './Welcome/Components/HeroBanner.vue';
import StepList from './Welcome/Components/StepList.vue';
import SwapList from './Welcome/Components/SwapList.vue';

const { t, locale } = useI18n();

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
            <StepList />
            <FaqList />
            <CtaBand />
        </main>

        <GuestFooter />
    </div>
</template>
