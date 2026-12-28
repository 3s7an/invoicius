import { router } from '@inertiajs/vue3';
import { useConfirm } from '@/composables/useConfirm';
import { i18n } from '@/i18n';
import { formatAmount } from '@/utils/formatters';
import type { InvoiceResource } from '@/types';

export function useInvoiceActions() {
    const { t } = i18n.global;
    const { confirm } = useConfirm();

    function updateStatus(invoice: InvoiceResource, statusId: number): void {
        router.patch(
            route('invoices.update-status', invoice.id),
            { invoice_status_id: statusId },
            { preserveScroll: true, preserveState: true },
        );
    }

    async function confirmDelete(invoice: InvoiceResource): Promise<void> {
        const confirmed = await confirm({
            title: t('invoices.table.deleteTitle', { number: invoice.number }),
            message: t('invoices.table.deleteMessage', {
                client: invoice.recipient_name || '—',
                amount: `${formatAmount(invoice.total_price)} ${invoice.currency_symbol}`,
            }),
            confirmLabel: t('invoices.table.deleteButton'),
        });

        if (confirmed) router.delete(route('invoices.destroy', invoice.id), { preserveScroll: true });
    }

    return { updateStatus, confirmDelete };
}
