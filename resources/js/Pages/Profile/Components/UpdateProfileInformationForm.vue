<template>
    <ProfileSection :title="t('profile.info.title')" :description="t('profile.info.description')">
        <form class="space-y-6" @submit.prevent="form.patch(route('profile.update'))">
            <div class="grid gap-x-3 gap-y-4 sm:grid-cols-2">
                <FormField id="name" :label="t('common.name')" :error="form.errors.name">
                    <TextInput id="name" v-model="form.name" type="text" autocomplete="name" required />
                </FormField>
                <FormField id="email" :label="t('common.email')" :error="form.errors.email">
                    <TextInput id="email" v-model="form.email" type="email" autocomplete="username" required />
                </FormField>
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="mt-2 text-sm text-gray-800">
                    {{ t('profile.info.emailUnverified') }}
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="rounded-small text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2"
                    >
                        {{ t('profile.info.resendVerification') }}
                    </Link>
                </p>

                <div v-show="status === 'verification-link-sent'" class="mt-2 text-sm font-medium text-primary">
                    {{ t('profile.info.verificationSent') }}
                </div>
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">{{ t('common.save') }}</PrimaryButton>
                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p v-if="form.recentlySuccessful" class="text-sm text-gray-600">{{ t('common.saved') }}</p>
                </Transition>
            </div>
        </form>
    </ProfileSection>
</template>



<script setup lang="ts">
import ProfileSection from './ProfileSection.vue';
import FormField from '@/Components/FormField.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import type { AuthUser } from '@/types/inertia';

const { t } = useI18n();

defineProps<{
    mustVerifyEmail?: boolean
    status?: string
}>();

const user = (usePage().props as unknown as { auth: { user: AuthUser } }).auth.user;

const form = useForm<{ name: string; email: string }>({
    name: user.name,
    email: user.email,
});
</script>
