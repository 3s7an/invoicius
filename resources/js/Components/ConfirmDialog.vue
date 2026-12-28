<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import DangerButton from '@/Components/DangerButton.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useConfirm } from '@/composables/useConfirm';

const { t } = useI18n();
const { state, answer, settle } = useConfirm();
</script>

<template>
    <!-- In <body>, because an open drawer makes the rest of the page inert. -->
    <Teleport to="body">
        <Modal :show="state.show" max-width="md" :label="state.title" @close="answer(false)" @closed="settle">
            <div class="flex gap-4 p-5 sm:p-6">
                <span class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-field bg-danger-soft text-danger sm:flex">
                    <i :class="`pi pi-${state.icon ?? 'trash'}`" aria-hidden="true" />
                </span>
                <div class="min-w-0">
                    <h2 class="text-lg font-bold leading-snug text-gray-900">{{ state.title }}</h2>
                    <p class="mt-1 text-[15px] text-gray-600">{{ state.message }}</p>
                </div>
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-gray-200 px-5 py-3.5 sm:flex-row sm:justify-end sm:px-6">
                <SecondaryButton autofocus @click="answer(false)">{{ state.cancelLabel ?? t('common.cancel') }}</SecondaryButton>
                <DangerButton type="button" @click="answer(true)">{{ state.confirmLabel }}</DangerButton>
            </div>
        </Modal>
    </Teleport>
</template>
