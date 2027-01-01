declare namespace App {
    namespace DTOs {
        namespace Chat {
            export type ChatActionData = {
                readonly id: string;
                readonly tool: string;
                readonly status: App.Enums.ChatActionStatus;
                readonly subject: string | null;
                readonly links: App.DTOs.Chat.ChatLinkData[];
            };
            export type ChatCardData = {
                readonly id: string;
                readonly tool: string;
                readonly fields: App.DTOs.Chat.ChatCardFieldData[];
                readonly items: App.DTOs.Chat.ChatCardItemData[];
                readonly totals: App.DTOs.Chat.ChatCardTotalsData | null;
                readonly incompleteProfile: boolean;
                readonly outdated: boolean;
                readonly version: string;
            };
            export type ChatCardFieldData = {
                readonly name: string;
                readonly value: string | null;
                readonly previous: string | null;
                readonly changed: boolean;
            };
            export type ChatCardItemData = {
                readonly name: string;
                readonly quantity: number;
                readonly unit: string;
                readonly unitPrice: number;
                readonly vatCode: string | null;
                readonly totalWithVat: number;
            };
            export type ChatCardTotalsData = {
                readonly withoutVat: number;
                readonly vat: number;
                readonly total: number;
                readonly currency: string;
            };
            export type ChatLinkData = {
                readonly type: "invoice" | "pdf" | "recipient";
                readonly url: string;
            };
            export type ChatMessageData = {
                readonly id: string;
                readonly role: "user" | "assistant";
                readonly text: string;
                readonly actions: App.DTOs.Chat.ChatActionData[];
            };
            export type ChatStateData = {
                readonly conversationId: string | null;
                readonly messages: App.DTOs.Chat.ChatMessageData[];
                readonly cards: App.DTOs.Chat.ChatCardData[];
                readonly busy: boolean;
                readonly blocked: App.Enums.ChatErrorCode | null;
            };
        }
        namespace Forms {
            export type InvoiceFormData = {
                readonly number: string;
                readonly variable_symbol: string;
                readonly issue_date: string;
                readonly due_date: string;
                readonly currency_id: number;
                readonly recipient_id: number | null;
                readonly issuer: App.DTOs.Forms.InvoiceIssuerData;
                readonly recipient: App.DTOs.Forms.InvoiceRecipientData;
                readonly items: App.DTOs.Forms.InvoiceItemData[];
            };
            export type InvoiceIssuerData = {
                readonly name: string | null;
                readonly street: string | null;
                readonly street_num: string | null;
                readonly city: string | null;
                readonly zip: string | null;
                readonly state: string | null;
                readonly ico: string | null;
                readonly dic: string | null;
                readonly ic_dph: string | null;
            };
            export type InvoiceItemData = {
                readonly name: string;
                readonly quantity: number;
                readonly unit: string;
                readonly unit_price: number;
                readonly vat_type_id: number | null;
            };
            export type InvoiceRecipientData = {
                readonly recipient_name: string | null;
                readonly recipient_street: string | null;
                readonly recipient_street_num: string | null;
                readonly recipient_city: string | null;
                readonly recipient_zip: string | null;
                readonly recipient_state: string | null;
                readonly recipient_ico: string | null;
                readonly recipient_dic: string | null;
                readonly recipient_ic_dph: string | null;
                readonly recipient_iban: string | null;
            };
        }
        namespace Output {
            export type AutomatizationData = {
                readonly id: number;
                readonly type: App.Enums.AutomatizationType;
                readonly type_label: string;
                readonly recipient_id: number | null;
                readonly recipient: App.DTOs.Output.RecipientData | null;
                readonly date_trigger: string | null;
                readonly is_active: boolean;
                readonly items:
                    | {
                          name: string;
                          quantity: number;
                          unit: string;
                          unit_price: number;
                          vat_type_id: number | null;
                      }[]
                    | null;
            };
            export type AutomatizationTypeData = {
                readonly value: App.Enums.AutomatizationType;
                readonly label: string;
                readonly description: string;
                readonly requires_recipient: boolean;
                readonly requires_items: boolean;
                readonly uses_daily_schedule: boolean;
            };
            export type CurrencyData = {
                readonly id: number;
                readonly name: string;
                readonly symbol: string;
            };
            export type InvoiceData = {
                readonly id: number;
                readonly number: string;
                readonly variable_symbol: string | null;
                readonly recipient_name: string | null;
                readonly recipient_street: string | null;
                readonly recipient_street_num: string | null;
                readonly recipient_city: string | null;
                readonly recipient_zip: string | null;
                readonly recipient_state: string | null;
                readonly recipient_ico: string | null;
                readonly recipient_dic: string | null;
                readonly recipient_ic_dph: string | null;
                readonly iban: string | null;
                readonly total_price: number;
                readonly issue_date: string | null;
                readonly due_date: string | null;
                readonly currency_id: number | null;
                readonly currency_symbol: string;
                readonly recipient_id: number | null;
                readonly invoice_status_id: number | null;
                readonly invoice_status: App.DTOs.Output.InvoiceStatusData | null;
                readonly items: App.DTOs.Output.InvoiceLineData[] | null;
                readonly created_at: string | null;
            };
            export type InvoiceLineData = {
                readonly id: number;
                readonly name: string;
                readonly unit: string | null;
                readonly quantity: number;
                readonly unit_price: number;
                readonly vat_type_id: number | null;
                readonly line_total: number;
            };
            export type InvoiceStatusData = {
                readonly id: number;
                readonly code: string;
                readonly name: string | null;
            };
            export type RecipientData = {
                readonly id: number;
                readonly name: string | null;
                readonly company_name: string | null;
                readonly email: string | null;
                readonly street: string | null;
                readonly street_num: string | null;
                readonly city: string | null;
                readonly zip: string | null;
                readonly state: string | null;
                readonly ico: string | null;
                readonly dic: string | null;
                readonly ic_dph: string | null;
                readonly iban: string | null;
                readonly invoice_count: number;
                readonly invoiced: {
                    amount: number;
                    symbol: string;
                }[];
                readonly overdue: {
                    amount: number;
                    symbol: string;
                }[];
            };
            export type VatTypeData = {
                readonly id: number;
                readonly code: string;
                readonly rate: number;
            };
        }
    }
    namespace Enums {
        export type AutomatizationType =
            "invoice_auto_gen" | "invoice_report" | "invoice_due_reminder";
        export type ChatActionStatus =
            "started" | "done" | "cancelled" | "failed";
        export type ChatErrorCode =
            | "credit_used"
            | "unavailable"
            | "overloaded"
            | "busy"
            | "conversation_full"
            | "nothing_to_confirm"
            | "card_changed"
            | "other_conversation"
            | "cut_off"
            | "failed";
        export type InvoiceDesign =
            "clean" | "header" | "receipt" | "panel" | "classic" | "big_total";
        export type InvoiceStatusCode = "draft" | "sent" | "paid" | "overdue";
    }
}
