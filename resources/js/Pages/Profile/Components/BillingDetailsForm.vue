<template>
    <!-- eslint-disable vue/no-mutating-props -->
    <ProfileSection :title="t('profile.billing.title')" :description="t('profile.billing.description')">
        <div class="space-y-6">
            <div class="grid grid-cols-6 gap-x-3 gap-y-4">
                <FormField :id="id('ico')" class="col-span-3 xl:col-span-2" :label="t('invoices.issuer.companyRegNo')" :error="form.errors.ico">
                    <TextInput :id="id('ico')" v-model="form.ico" type="text" autocomplete="off" />
                </FormField>
                <FormField :id="id('dic')" class="col-span-3 xl:col-span-2" :label="t('invoices.issuer.taxId')" :error="form.errors.dic">
                    <TextInput :id="id('dic')" v-model="form.dic" type="text" autocomplete="off" />
                </FormField>
                <FormField :id="id('ic_dph')" class="col-span-6 xl:col-span-2" :label="t('invoices.issuer.vatId')" optional :error="form.errors.ic_dph">
                    <TextInput :id="id('ic_dph')" v-model="form.ic_dph" type="text" autocomplete="off" />
                </FormField>
                <FormField :id="id('street')" class="col-span-4" :label="t('invoices.issuer.street')" :error="form.errors.street">
                    <TextInput :id="id('street')" v-model="form.street" type="text" autocomplete="street-address" />
                </FormField>
                <FormField :id="id('street_num')" class="col-span-2" :label="t('invoices.issuer.streetNum')" :error="form.errors.street_num">
                    <TextInput :id="id('street_num')" v-model="form.street_num" type="text" autocomplete="off" />
                </FormField>
                <FormField :id="id('zip')" class="col-span-2" :label="t('invoices.issuer.zip')" :error="form.errors.zip">
                    <TextInput :id="id('zip')" v-model="form.zip" type="text" autocomplete="postal-code" />
                </FormField>
                <FormField :id="id('city')" class="col-span-4 xl:col-span-2" :label="t('invoices.issuer.city')" :error="form.errors.city">
                    <TextInput :id="id('city')" v-model="form.city" type="text" autocomplete="address-level2" />
                </FormField>
                <FormField :id="id('state')" class="col-span-6 xl:col-span-2" :label="t('invoices.issuer.country')" :error="form.errors.state">
                    <AppSelect v-model="form.state" :input-id="id('state')" :options="countries" option-label="name" option-value="code" :placeholder="t('invoices.issuer.selectCountry')" filter />
                </FormField>
                <FormField :id="id('iban')" class="col-span-6" label="IBAN" :error="form.errors.iban">
                    <TextInput :id="id('iban')" v-model="form.iban" type="text" autocomplete="off" />
                </FormField>
                <FormField :id="id('currency_id')" class="col-span-6 sm:col-span-3" :label="t('profile.billing.defaultCurrency')" :error="form.errors.currency_id">
                    <AppSelect v-model="form.currency_id" :input-id="id('currency_id')" :options="currencyOptions" placeholder="—" />
                </FormField>
                <FormField :id="id('default_vat_type_id')" class="col-span-6 sm:col-span-3" :label="t('profile.billing.defaultVatType')" :error="form.errors.default_vat_type_id">
                    <AppSelect v-model="form.default_vat_type_id" :input-id="id('default_vat_type_id')" :options="vatTypeOptions" placeholder="—" />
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
        </div>
    </ProfileSection>
</template>

<script setup lang="ts">
import ProfileSection from './ProfileSection.vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { formatVatTypeLabel } from '@/utils/vatTypes';
import AppSelect from '@/Components/AppSelect.vue';
import FormField from '@/Components/FormField.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { currencyName, getCountries } from '@/Pages/Invoices/Utils/helpers';
import type { InertiaForm } from '@inertiajs/vue3';
import type { BillingDetailsFormData } from '../Utils/profileFormDefaults';
import type { CurrencyResource, VatTypeResource } from '@/types';

const { t, locale } = useI18n();

interface Props {
    form: InertiaForm<BillingDetailsFormData>
    idPrefix?: string
    currencies?: CurrencyResource[]
    vatTypes?: VatTypeResource[]
}

const props = withDefaults(defineProps<Props>(), {
    idPrefix: 'billing',
    currencies: () => [],
    vatTypes: () => [],
});

const countries = computed(() => getCountries(locale.value));

const currencyOptions = computed(() =>
    props.currencies.map((currency) => ({
        value: currency.id,
        label: `${currencyName(currency.symbol, currency.name)} (${currency.symbol})`,
    })),
);

const vatTypeOptions = computed(() =>
    props.vatTypes.map((vatType) => ({
        value: vatType.id,
        label: formatVatTypeLabel(vatType),
    })),
);

function id(name: string): string {
    return `${props.idPrefix}-${name}`;
}
</script>
