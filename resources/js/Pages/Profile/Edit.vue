<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import ConnectedAppsSection from './Components/ConnectedAppsSection.vue';
import DeleteUserForm from './Components/DeleteUserForm.vue';
import BillingDetailsForm from './Components/BillingDetailsForm.vue';
import ProfileInvoiceSettingsSection from './Components/ProfileInvoiceSettingsSection.vue';
import InvoiceDesignForm from './Components/InvoiceDesignForm.vue';
import UpdatePasswordForm from './Components/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Components/UpdateProfileInformationForm.vue';
import { useProfileForms } from './Composables/useProfileForms';
import type { ConnectedApp } from './Utils/connectedApps';
import type { CurrencyResource, VatTypeResource } from '@/types';

const { t } = useI18n();

defineProps<{
    mustVerifyEmail?: boolean
    status?: string
    currencies: CurrencyResource[]
    vat_types: VatTypeResource[]
    mcp: { url: string; apps: ConnectedApp[] } | null
}>();

const {
    user,
    invoiceSettingsForm,
    billingDetailsForm,
    submitInvoiceSettings,
    submitBillingDetails,
} = useProfileForms();
</script>

<template>
    <Head :title="t('profile.pageTitle')" />

    <AuthenticatedLayout>
        <PageHeader :title="t('profile.pageTitle')">
            <template v-if="user" #subtitle>{{ user.email }}</template>
        </PageHeader>

        <div class="space-y-4">
            <UpdateProfileInformationForm :must-verify-email="mustVerifyEmail" :status="status" />

            <!-- TODO: re-enable when ready
            <ProfileInvoiceSettingsSection
                :form="invoiceSettingsForm"
                :user="user"
                :on-submit="submitInvoiceSettings"
            />
            -->

            <form @submit.prevent="submitBillingDetails">
                <BillingDetailsForm
                    :form="billingDetailsForm"
                    id-prefix="profile-billing"
                    :currencies="currencies"
                    :vat-types="vat_types"
                />
            </form>

            <InvoiceDesignForm />

            <ConnectedAppsSection v-if="mcp" :url="mcp.url" :apps="mcp.apps" />

            <UpdatePasswordForm />

            <DeleteUserForm />
        </div>
    </AuthenticatedLayout>
</template>
