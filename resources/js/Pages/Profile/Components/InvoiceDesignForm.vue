<template>
    <ProfileSection :title="t('profile.invoiceDesign.title')" :description="t('profile.invoiceDesign.description')">
        <form class="space-y-6" @submit.prevent="save">
            <fieldset>
                <legend class="sr-only">{{ t('profile.invoiceDesign.title') }}</legend>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                    <label v-for="design in INVOICE_DESIGNS" :key="design" class="group cursor-pointer">
                        <input v-model="form.invoice_design" type="radio" name="invoice_design" :value="design" class="peer sr-only">
                        <span
                            class="block overflow-hidden rounded-field border border-line transition group-hover:border-primary peer-checked:border-primary peer-checked:ring-2 peer-checked:ring-primary peer-focus-visible:ring-2 peer-focus-visible:ring-primary peer-focus-visible:ring-offset-4"
                        >
                            <img :src="`/images/invoice-designs/${design}.webp`" alt="" width="560" height="792" loading="lazy" class="block h-auto w-full">
                        </span>
                        <span class="mt-2 flex items-center gap-2 text-sm font-medium text-gray-900 peer-checked:text-primary">
                            {{ t(`profile.invoiceDesign.options.${design}`) }}
                            <i v-if="form.invoice_design === design" class="pi pi-check text-xs" aria-hidden="true" />
                        </span>
                    </label>
                </div>
            </fieldset>
            <InputError :message="form.errors.invoice_design" />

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
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { INVOICE_DESIGNS, type InvoiceDesign } from '../Utils/invoiceDesigns';
import { useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import type { AuthUser } from '@/types/inertia';

const { t } = useI18n();

const form = useForm<{ invoice_design: InvoiceDesign }>({
    invoice_design: (usePage().props as unknown as { auth: { user: AuthUser } }).auth.user.invoice_design,
});

function save(): void {
    form.patch(route('profile.invoice-settings.update'), { preserveScroll: true });
}
</script>
