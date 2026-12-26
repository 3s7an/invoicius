import type { AutomatizationTypeValue, RecipientResource } from '@/types'
import type { InvoiceItemFormData } from '@/Pages/Invoices/Utils/invoiceFormDefaults'

export interface AutomatizationTypeOption {
    value: string
    label: string
    icon: string
    description: string
    requires_recipient: boolean
    requires_items: boolean
    uses_daily_schedule: boolean
}

export interface Automatization {
    id: number
    type: AutomatizationTypeValue
    type_label: string
    recipient_id: number | null
    recipient?: RecipientResource | null
    date_trigger: string | null
    is_active: boolean
    items: InvoiceItemFormData[] | null
}
