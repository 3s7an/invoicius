import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { clearErrorsOnChange } from '@/utils/formErrors';
import { createRecipientFormDefaults } from '../Utils/recipientFormDefaults';
import type { RecipientFormData } from '../Utils/recipientFormDefaults';
import type { RecipientResource } from '@/types';

interface RecipientFormProps {
    mode?: 'create' | 'edit'
    recipient?: RecipientResource | null
    fromInvoice?: boolean
    fromFirstSteps?: boolean
}

export function useRecipientForm(props: RecipientFormProps) {
    const { t } = useI18n();
    const isEdit = computed(() => props.mode === 'edit');

    const form = useForm<RecipientFormData>(
        createRecipientFormDefaults({
            mode: props.mode,
            recipient: props.recipient,
            fromInvoice: props.fromInvoice,
            fromFirstSteps: props.fromFirstSteps,
        })
    );

    clearErrorsOnChange(form);

    const submitLabel = computed(() => (isEdit.value ? t('recipients.form.saveClient') : t('recipients.form.createClient')));
    const processingLabel = computed(() => (isEdit.value ? t('common.saving') : t('common.creating')));

    return { form, submitLabel, processingLabel };
}
