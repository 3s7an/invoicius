<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useConfirm } from '@/composables/useConfirm';
import ProfileSection from './ProfileSection.vue';
import type { ConnectedApp } from '../Utils/connectedApps';

const { t, locale } = useI18n();
const { confirm } = useConfirm();

const props = defineProps<{
    url: string
    apps: ConnectedApp[]
}>();

const copied = ref(false);

const copyUrl = async (): Promise<void> => {
    await navigator.clipboard.writeText(props.url);
    copied.value = true;
    setTimeout(() => { copied.value = false; }, 2000);
};

const lastActive = (app: ConnectedApp): string =>
    app.last_active_at === null
        ? ''
        : t('profile.connectedApps.lastActive', {
            date: new Date(app.last_active_at).toLocaleString(locale.value, { dateStyle: 'medium', timeStyle: 'short' }),
        });

const disconnect = async (app: ConnectedApp): Promise<void> => {
    const confirmed = await confirm({
        title: t('profile.connectedApps.confirmTitle', { app: app.name }),
        message: t('profile.connectedApps.confirmText'),
        confirmLabel: t('profile.connectedApps.disconnect'),
        icon: 'link',
    });

    if (confirmed) {
        router.delete(route('connected-apps.destroy', app.id), { preserveScroll: true });
    }
};
</script>

<template>
    <ProfileSection :title="t('profile.connectedApps.title')" :description="t('profile.connectedApps.description')">
        <p class="text-sm font-semibold text-gray-900">{{ t('profile.connectedApps.address') }}</p>
        <div class="mt-1 flex flex-wrap items-center gap-3">
            <code class="min-w-0 break-all text-[15px] text-gray-900">{{ url }}</code>
            <SecondaryButton @click="copyUrl">
                <span aria-live="polite">{{ copied ? t('profile.connectedApps.copied') : t('profile.connectedApps.copy') }}</span>
            </SecondaryButton>
        </div>
        <p class="mt-1 text-sm text-gray-600">{{ t('profile.connectedApps.addressHint') }}</p>

        <p v-if="apps.length === 0" class="mt-5 text-[15px] text-gray-600">{{ t('profile.connectedApps.empty') }}</p>
        <ul v-else class="mt-5 divide-y divide-gray-200 border-y border-gray-200">
            <li v-for="app in apps" :key="app.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                <div class="min-w-0">
                    <p class="break-words font-semibold text-gray-900">{{ app.name }}</p>
                    <p class="text-sm text-gray-600">{{ lastActive(app) }}</p>
                </div>
                <SecondaryButton class="!text-danger" @click="disconnect(app)">{{ t('profile.connectedApps.disconnect') }}</SecondaryButton>
            </li>
        </ul>
    </ProfileSection>
</template>
