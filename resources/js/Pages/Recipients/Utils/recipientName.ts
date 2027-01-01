import type { RecipientData } from '@/types';

export function recipientName(recipient: RecipientData): string {
    return recipient.company_name || recipient.name || '—';
}
