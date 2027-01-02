import type { PageProps as InertiaPageProps } from '@inertiajs/core'
import type { route as Ziggy } from 'ziggy-js'
import type { InvoiceDesign } from '@/Pages/Profile/Utils/invoiceDesigns'

declare global {
    const route: typeof Ziggy
}

declare module '@vue/runtime-core' {
    interface ComponentCustomProperties {
        route: typeof Ziggy
    }
}

export interface AuthUser {
    id: number
    name: string
    email: string
    email_verified_at: string | null
    company_name: string | null
    company_logo: { url: string } | null
    company_logo_id: number | null
    street: string | null
    street_num: string | null
    city: string | null
    zip: string | null
    state: string | null
    ico: string | null
    dic: string | null
    ic_dph: string | null
    iban: string | null
    currency_id: number | null
    default_vat_type_id: number | null
    invoice_design: InvoiceDesign
}

/** Shared props on public pages, where nobody has to be signed in. */
export interface GuestPageProps extends InertiaPageProps {
    auth: { user: AuthUser | null }
    mcp_enabled: boolean
    chat_enabled: boolean
}

export type AppLocale = 'sk' | 'en'

declare module '@inertiajs/vue3' {
    interface PageProps extends InertiaPageProps {
        auth: { user: AuthUser }
        mcp_enabled: boolean
        chat_enabled: boolean
        flash: { success?: string; error?: string }
        locale: AppLocale
    }
}
