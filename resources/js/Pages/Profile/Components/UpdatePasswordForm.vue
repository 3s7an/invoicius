<template>
    <ProfileSection :title="t('profile.password.title')" :description="t('profile.password.description')">
        <SecondaryButton v-if="!editing" @click="startEditing">{{ t('profile.password.change') }}</SecondaryButton>

        <form v-else class="space-y-6" @submit.prevent="updatePassword">
            <div class="grid gap-x-3 gap-y-4 sm:grid-cols-3">
                <FormField id="current_password" :label="t('profile.password.current')" :error="form.errors.current_password">
                    <TextInput id="current_password" ref="currentPasswordInput" v-model="form.current_password" type="password" autocomplete="current-password" />
                </FormField>
                <FormField id="password" :label="t('profile.password.new')" :error="form.errors.password">
                    <TextInput id="password" ref="passwordInput" v-model="form.password" type="password" autocomplete="new-password" />
                </FormField>
                <FormField id="password_confirmation" :label="t('common.passwordConfirmation')" :error="form.errors.password_confirmation">
                    <TextInput id="password_confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" />
                </FormField>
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
import SecondaryButton from '@/Components/SecondaryButton.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const editing = ref(false);

function startEditing(): void {
    editing.value = true;
    nextTick(() => currentPasswordInput.value?.focus());
}

const passwordInput = ref<{ focus: () => void } | null>(null);
const currentPasswordInput = ref<{ focus: () => void } | null>(null);

const form = useForm<{ current_password: string; password: string; password_confirmation: string }>({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = (): void => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value?.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value?.focus();
            }
        },
    });
};
</script>
