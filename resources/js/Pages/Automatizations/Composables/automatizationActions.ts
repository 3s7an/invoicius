import { router } from '@inertiajs/vue3';
import type { FormDataConvertible } from '@inertiajs/core';
import { useConfirm } from '@/composables/useConfirm';
import { i18n } from '@/i18n';
import { AutomatizationType } from '@/Pages/Automatizations/Utils/automatizationTypes';
import { toDateString } from '@/utils/formatters';
import type { AutomatizationData } from '@/types';

type Payload = Record<string, FormDataConvertible>;

export function useAutomatizationActions() {
    const { t } = i18n.global;
    const { confirm } = useConfirm();

    function buildUpdatePayload(automatization: AutomatizationData, overrides: Payload = {}): Payload {
        const payload: Payload = {
            type: automatization.type,
            date_trigger: automatization.date_trigger ? toDateString(automatization.date_trigger) : null,
            is_active: automatization.is_active,
            ...overrides,
        };

        if (automatization.type === AutomatizationType.InvoiceAutoGen) {
            payload.recipient_id = automatization.recipient_id;
            payload.items = (automatization.items ?? []).map((item) => ({ ...item }));
        }

        return payload;
    }

    function toggleActive(automatization: AutomatizationData): void {
        router.patch(
            route('automatizations.update', automatization.id),
            buildUpdatePayload(automatization, { is_active: !automatization.is_active }),
            { preserveScroll: true },
        );
    }

    async function confirmDelete(automatization: AutomatizationData): Promise<void> {
        const confirmed = await confirm({
            title: t('automatizations.deleteTitle', { label: automatization.type_label }),
            message: t('automatizations.deleteMessage'),
            confirmLabel: t('automatizations.deleteButton'),
        });

        if (confirmed) router.delete(route('automatizations.destroy', automatization.id), { preserveScroll: true });
    }

    return { toggleActive, confirmDelete };
}
