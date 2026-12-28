<script setup lang="ts">
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import HelperCard from '@/Pages/Automatizations/Components/HelperCard.vue';
import AutomatizationFormModal from '@/Pages/Automatizations/Components/AutomatizationFormModal.vue';
import PageHeader from '@/Components/PageHeader.vue';
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { AutomatizationType } from './Utils/automatizationTypes';
import type { Automatization, AutomatizationTypeOption } from './Utils/types';
import type { AutomatizationTypeValue, RecipientResource, VatTypeResource } from '@/types';

const { t } = useI18n();

const props = defineProps<{
    automatizations: Automatization[]
    recipients: RecipientResource[]
    automatization_types: AutomatizationTypeOption[]
    vat_types: VatTypeResource[]
    currency_symbol?: string
    editing_automatization?: Automatization | null
    creating?: boolean
}>();

const showModal = ref(!!props.editing_automatization || !!props.creating);
// Remounts the form on every opening, so it never shows values from the previous one.
const modalKey = ref(0);
const editingAutomatization = ref<Automatization | null>(props.editing_automatization ?? null);

/** Set when the form is opened from a helper's card, so the choice of helper is skipped. */
const presetType = ref<AutomatizationTypeValue | null>(null);

const helpers = computed(() => props.automatization_types.map((helper) => ({
    helper,
    automatizations: props.automatizations.filter((automatization) => automatization.type === helper.value),
})));

/** The only helper with a longer list: one task for every client. */
const isWide = (type: AutomatizationTypeValue) => type === AutomatizationType.InvoiceAutoGen;

function openCreate(type: AutomatizationTypeValue | null = null) {
    presetType.value = type;
    editingAutomatization.value = null;
    modalKey.value++;
    showModal.value = true;
}

function openEdit(automatization: Automatization) {
    editingAutomatization.value = automatization;
    modalKey.value++;
    showModal.value = true;
}
</script>

<template>
    <Head :title="t('automatizations.pageTitle')" />

    <AuthenticatedLayout>
        <PageHeader :title="t('automatizations.pageTitle')">
            <template #subtitle>{{ t('automatizations.subtitle') }}</template>
            <template #actions>
                <button type="button" class="btn btn-primary" @click="openCreate()">
                    <i class="pi pi-plus text-xs" aria-hidden="true" />
                    {{ t('automatizations.newAutomatization') }}
                </button>
            </template>
        </PageHeader>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2 xl:gap-5">
            <HelperCard
                v-for="{ helper, automatizations: tasks } in helpers"
                :key="helper.value"
                :class="{ 'xl:col-span-2': isWide(helper.value) }"
                :wide="isWide(helper.value)"
                :helper="helper"
                :automatizations="tasks"
                :vat-types="vat_types"
                :currency-symbol="currency_symbol ?? '€'"
                @add="openCreate(helper.value)"
                @edit="openEdit"
            />
        </div>
    </AuthenticatedLayout>

    <AutomatizationFormModal
        :key="modalKey"
        :show="showModal"
        :automatization="editingAutomatization"
        :preset-type="presetType"
        :recipients="recipients"
        :automatization-types="automatization_types"
        :vat-types="vat_types"
        :currency-symbol="currency_symbol"
        @close="showModal = false"
    />
</template>
