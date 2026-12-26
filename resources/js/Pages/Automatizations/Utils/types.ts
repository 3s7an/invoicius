import type { AutomatizationTypeValue, RecipientResource } from '@/types'

export interface AutomatizationTypeOption {
    value: string
    label: string
    icon: string
    description: string
    requires_recipient: boolean
    requires_item_names: boolean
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
    item_names: string[]
}
