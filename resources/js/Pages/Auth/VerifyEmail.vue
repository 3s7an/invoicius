<script setup lang="ts">
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import type { AuthUser } from '@/types/inertia';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps<{ status?: string }>();

const page = usePage<{ auth: { user: AuthUser } }>();
const form = useForm<Record<string, never>>({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);
</script>

<template>
    <GuestLayout
        :card-title="t('auth.verifyEmail.cardTitle')"
        :title="t('auth.verifyEmail.title')"
        :lead="t('auth.verifyEmail.description', { email: page.props.auth.user.email })"
    >
        <Head :title="t('auth.verifyEmail.title')" />

        <div v-if="verificationLinkSent" class="g-note">
            {{ t('auth.verifyEmail.linkSent') }}
        </div>

        <form class="g-form" @submit.prevent="submit">
            <button type="submit" class="g-pill g-pill--block" :disabled="form.processing">
                {{ t('auth.verifyEmail.submit') }}
            </button>
        </form>

        <template #footer>
            <span class="mb-3 block">
                {{ t('auth.verifyEmail.wrongAddress') }}
                <Link :href="route('profile.edit')" class="g-text-link">{{ t('auth.verifyEmail.fixAddress') }}</Link>
            </span>
            <Link :href="route('logout')" method="post" as="button" class="g-text-link">
                {{ t('nav.logout') }}
            </Link>
        </template>
    </GuestLayout>
</template>
