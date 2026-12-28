<script setup lang="ts">
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import Modal from '@/Components/Modal.vue';
import CloseButton from '@/Components/CloseButton.vue';
import FormField from '@/Components/FormField.vue';
import TextInput from '@/Components/TextInput.vue';
import AppSelect from '@/Components/AppSelect.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useConfirm } from '@/composables/useConfirm';
import { focusFirstError } from '@/utils/formErrors';
import { getCountries } from '@/Pages/Invoices/Utils/helpers';
import { useRecipientForm } from '../Composables/useRecipientForm';
import { recipientPayload } from '../Utils/recipientFormDefaults';
import type { RecipientResource } from '@/types';

const { t, locale } = useI18n();

interface Props {
    show: boolean
    recipient?: RecipientResource | null
    /** Opened over the invoice panel, which then picks the new client. */
    fromInvoice?: boolean
    fromFirstSteps?: boolean
}

const props = withDefaults(defineProps<Props>(), { recipient: null, fromInvoice: false, fromFirstSteps: false });
const emit = defineEmits<{ close: [] }>();

const isEdit = computed(() => props.recipient != null);

const { form, submitLabel, processingLabel } = useRecipientForm({
    mode: isEdit.value ? 'edit' : 'create',
    recipient: props.recipient,
    fromInvoice: props.fromInvoice,
    fromFirstSteps: props.fromFirstSteps,
});

const heading = computed(() => (isEdit.value ? t('recipients.modal.editTitle') : t('recipients.modal.newTitle')));
const countries = computed(() => getCountries(locale.value));

const formElement = ref<HTMLFormElement | null>(null);
const { confirmDiscard } = useConfirm();

async function requestClose(): Promise<void> {
    if (await confirmDiscard(form.isDirty)) emit('close');
}

function submitModal() {
    const request = form.transform(recipientPayload);
    if (isEdit.value && props.recipient) {
        request.put(route('recipients.update', props.recipient.id), {
            preserveScroll: true,
            onSuccess: () => emit('close'),
            onError: () => focusFirstError(formElement.value),
        });
    } else {
        request.post(route('recipients.store'), {
            preserveScroll: true,
            onSuccess: () => emit('close'),
            onError: () => focusFirstError(formElement.value),
        });
    }
}
</script>

<template>
    <Modal :show="show" max-width="2xl" :label="heading" @close="requestClose()">
        <div class="flex items-start gap-3 border-b border-gray-200 px-4 py-4 sm:px-6">
            <div class="min-w-0 flex-1">
                <h2 class="text-xl font-bold text-gray-900">{{ heading }}</h2>
                <p class="mt-0.5 text-sm text-gray-600">{{ t('recipients.modal.description') }}</p>
            </div>
            <CloseButton @click="requestClose()" />
        </div>

        <form ref="formElement" class="space-y-6 px-4 py-5 sm:px-6" @submit.prevent="submitModal">
            <section>
                <h3 class="mb-3 text-base font-bold text-gray-900">{{ t('recipients.modal.companyDetails') }}</h3>
                <div class="grid grid-cols-6 gap-x-3 gap-y-4">
                    <FormField id="modal-name" class="col-span-6 sm:col-span-3" :label="t('recipients.modal.companyName')" :error="form.errors.company_name || form.errors.name">
                        <TextInput id="modal-name" v-model="form.company_name" type="text" autocomplete="off" />
                    </FormField>
                    <FormField id="modal-email" class="col-span-6 sm:col-span-3" :label="t('recipients.modal.email')" optional :error="form.errors.email">
                        <TextInput id="modal-email" v-model="form.email" type="email" autocomplete="off" />
                    </FormField>
                    <FormField id="modal-ico" class="col-span-3 sm:col-span-2" :label="t('recipients.details.ico')" optional :error="form.errors.ico">
                        <TextInput id="modal-ico" v-model="form.ico" type="text" autocomplete="off" />
                    </FormField>
                    <FormField id="modal-dic" class="col-span-3 sm:col-span-2" :label="t('recipients.details.dic')" optional :error="form.errors.dic">
                        <TextInput id="modal-dic" v-model="form.dic" type="text" autocomplete="off" />
                    </FormField>
                    <FormField id="modal-ic_dph" class="col-span-6 sm:col-span-2" :label="t('recipients.details.icDph')" optional :error="form.errors.ic_dph">
                        <TextInput id="modal-ic_dph" v-model="form.ic_dph" type="text" autocomplete="off" />
                    </FormField>
                    <FormField id="modal-iban" class="col-span-6" :label="t('recipients.details.iban')" optional :error="form.errors.iban">
                        <TextInput id="modal-iban" v-model="form.iban" type="text" autocomplete="off" />
                    </FormField>
                </div>
            </section>

            <section>
                <h3 class="mb-3 text-base font-bold text-gray-900">{{ t('recipients.modal.address') }}</h3>
                <div class="grid grid-cols-6 gap-x-3 gap-y-4">
                    <FormField id="modal-street" class="col-span-4" :label="t('recipients.details.street')" :error="form.errors.street">
                        <TextInput id="modal-street" v-model="form.street" type="text" autocomplete="off" />
                    </FormField>
                    <FormField id="modal-street_num" class="col-span-2" :label="t('recipients.details.streetNum')" :error="form.errors.street_num">
                        <TextInput id="modal-street_num" v-model="form.street_num" type="text" autocomplete="off" />
                    </FormField>
                    <FormField id="modal-zip" class="col-span-2" :label="t('recipients.details.zip')" :error="form.errors.zip">
                        <TextInput id="modal-zip" v-model="form.zip" type="text" autocomplete="off" />
                    </FormField>
                    <FormField id="modal-city" class="col-span-4 sm:col-span-2" :label="t('recipients.details.city')" :error="form.errors.city">
                        <TextInput id="modal-city" v-model="form.city" type="text" autocomplete="off" />
                    </FormField>
                    <FormField id="modal-state" class="col-span-6 sm:col-span-2" :label="t('recipients.details.country')" :error="form.errors.state">
                        <AppSelect
                            v-model="form.state"
                            input-id="modal-state"
                            :options="countries"
                            option-label="name"
                            option-value="code"
                            :placeholder="t('recipients.details.selectCountry')"
                            filter
                        />
                    </FormField>
                </div>
            </section>

            <!-- Lets Enter submit the form; the visible button is in the footer. -->
            <button type="submit" class="hidden" tabindex="-1" aria-hidden="true" />
        </form>

        <div class="flex items-center justify-end gap-2 border-t border-gray-200 px-4 py-3.5 sm:px-6">
            <SecondaryButton type="button" @click="requestClose()">{{ t('common.cancel') }}</SecondaryButton>
            <PrimaryButton type="button" :disabled="form.processing" @click="submitModal">
                {{ form.processing ? processingLabel : submitLabel }}
            </PrimaryButton>
        </div>
    </Modal>
</template>
