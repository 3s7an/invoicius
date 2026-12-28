<template>
    <ProfileSection :title="t('profile.deleteAccount.title')" :description="t('profile.deleteAccount.description')">
        <SecondaryButton class="!text-danger" @click="confirmUserDeletion">{{ t('profile.deleteAccount.button') }}</SecondaryButton>

        <Modal :show="confirmingUserDeletion" max-width="lg" :label="t('profile.deleteAccount.confirmTitle')" @close="closeModal">
            <div class="p-5 sm:p-6">
                <h2 class="text-lg font-bold text-gray-900">{{ t('profile.deleteAccount.confirmTitle') }}</h2>
                <p class="mt-1 text-[15px] text-gray-600">{{ t('profile.deleteAccount.confirmDescription') }}</p>

                <FormField id="delete-password" class="mt-5" :label="t('common.password')" :error="form.errors.password">
                    <TextInput id="delete-password" ref="passwordInput" v-model="form.password" type="password" autocomplete="current-password" @keyup.enter="deleteUser" />
                </FormField>
            </div>
            <div class="flex justify-end gap-2 border-t border-gray-200 px-5 py-3.5 sm:px-6">
                <SecondaryButton @click="closeModal">{{ t('common.cancel') }}</SecondaryButton>
                <DangerButton type="button" :disabled="form.processing" @click="deleteUser">{{ t('profile.deleteAccount.button') }}</DangerButton>
            </div>
        </Modal>
    </ProfileSection>
</template>

<script setup lang="ts">
import ProfileSection from './ProfileSection.vue';
import DangerButton from '@/Components/DangerButton.vue';
import FormField from '@/Components/FormField.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const confirmingUserDeletion = ref(false);
const passwordInput = ref<{ focus: () => void } | null>(null);

const form = useForm<{ password: string }>({
    password: '',
});

const confirmUserDeletion = (): void => {
    confirmingUserDeletion.value = true;
    nextTick(() => passwordInput.value?.focus());
};

const deleteUser = (): void => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = (): void => {
    confirmingUserDeletion.value = false;
    form.clearErrors();
    form.reset();
};
</script>
