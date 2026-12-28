import type { RecipientResource } from '@/types';

export function recipientName(recipient: RecipientResource): string {
    return recipient.company_name || recipient.name || '—';
}
