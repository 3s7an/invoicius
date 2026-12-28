import type { AutomatizationTypeValue } from '@/types'
import type { CurrencyAmount } from '@/utils/formatters'

export interface InvoiceStats {
    total_invoiced: number
    paid: number
    awaiting: number
    overdue: number
    draft: number
}

export interface DashboardTodoItem {
    count: number
    amounts: CurrencyAmount[]
}

export interface DashboardTodo {
    overdue: DashboardTodoItem
    due_soon: DashboardTodoItem
    drafts: DashboardTodoItem
}

export interface DashboardRecentInvoice {
    id: number
    number: string
    recipient_name: string | null
    total_price: number
    currency_symbol: string
    invoice_status: { id: number; code: string; name: string } | null
    due_date: string | null
    created_at: string | null
}

/** What is already done, on an account without invoices. */
export interface DashboardFirstSteps {
    billing: boolean
    client: boolean
}

export interface DashboardAutomatization {
    type: AutomatizationTypeValue
    label: string
    active_count: number
    next_run: string | null
}
