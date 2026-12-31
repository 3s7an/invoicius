<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import GuestHero from '@/Components/Guest/GuestHero.vue';
import PaperSlip from '@/Components/Guest/PaperSlip.vue';
import { DEMO_INVOICE, DEMO_SUPPLIER, invoiceTotals } from '../Utils/demo';
import { useDemoFormat } from '../Composables/useDemoFormat';
import type { GuestPageProps } from '@/types/inertia';

const { t } = useI18n();
const page = usePage<GuestPageProps>();
const { money, amount, date } = useDemoFormat();

const totals = invoiceTotals(DEMO_INVOICE.items);
const parties = [
    { label: 'supplier', ...DEMO_SUPPLIER },
    { label: 'customer', ...DEMO_INVOICE.customer },
];
</script>

<template>
    <GuestHero
        :eyebrow="t('welcome.hero.eyebrow')"
        :title="t('welcome.hero.title')"
        :subtitle="t(page.props.mcp_enabled ? 'welcome.hero.subtitleWithMcp' : 'welcome.hero.subtitle')"
        :note="t(page.props.mcp_enabled ? 'welcome.hero.noteWithMcp' : 'welcome.hero.note')"
    >
        <template #actions>
            <Link :href="route('register')" class="g-pill g-pill--dark">
                {{ t('welcome.nav.register') }}
                <i class="pi pi-arrow-right" aria-hidden="true" />
            </Link>
            <Link :href="route('login')" class="g-pill g-pill--line">
                {{ t('welcome.nav.login') }}
            </Link>
        </template>

        <PaperSlip class="receipt" aria-hidden="true" :duration="900">
            <p class="number">{{ t('welcome.invoicePreview.title', { number: DEMO_INVOICE.number }) }}</p>
            <p class="dates">
                {{ t('welcome.invoicePreview.issued', { issued: date(DEMO_INVOICE.issuedAt), due: date(DEMO_INVOICE.dueAt) }) }}
            </p>

            <div class="part parties">
                <div v-for="party in parties" :key="party.label">
                    <small>{{ t(`welcome.invoicePreview.${party.label}`) }}</small>
                    <b>{{ party.name }}</b>
                    <small>{{ t('welcome.invoicePreview.companyId', { id: party.companyId }) }}</small>
                </div>
            </div>

            <div class="part">
                <div v-for="item in DEMO_INVOICE.items" :key="item.key" class="item">
                    <span>{{ t(`welcome.invoicePreview.items.${item.key}`) }}</span>
                    <span class="muted">{{ t(`welcome.invoicePreview.units.${item.unit}`, { count: item.quantity }) }}</span>
                    <b>{{ amount(item.quantity * item.unitPrice) }}</b>
                </div>
            </div>

            <div class="part">
                <div class="row"><span>{{ t('welcome.invoicePreview.base') }}</span><b>{{ money(totals.base) }}</b></div>
                <div v-for="row in totals.vatRows" :key="row.rate" class="row">
                    <span>{{ t('welcome.invoicePreview.vatRate', { rate: row.rate }) }}</span><b>{{ money(row.amount) }}</b>
                </div>
                <div class="total">
                    <span>{{ t('welcome.invoicePreview.grandTotal') }}</span><b>{{ money(totals.total) }}</b>
                </div>
            </div>

            <div class="part">
                <div class="row row--small"><span>IBAN</span><b>{{ DEMO_SUPPLIER.iban }}</b></div>
                <div class="row row--small">
                    <span>{{ t('welcome.invoicePreview.variableSymbol') }}</span><b>{{ DEMO_INVOICE.number }}</b>
                </div>
            </div>
        </PaperSlip>
    </GuestHero>
</template>

<style scoped>
/* the invoice hangs over the edge of the green block */
.receipt {
    --slip-padding: 56px clamp(24px, 2.5vw, 36px) 46px;
    align-self: start;
    margin-bottom: -44px;
    font-size: 15px;
}
.receipt small {
    display: block;
    color: var(--g-muted);
    font-size: 13px;
}
.receipt b { font-weight: 600; }
.number {
    font-size: 26px;
    font-weight: 700;
    line-height: 1.2;
    letter-spacing: -0.02em;
}
.dates {
    margin-top: 4px;
    color: var(--g-muted);
    font-size: 14px;
}
.part {
    margin-top: 24px;
    padding-top: 24px;
    border-top: 2px dashed var(--g-dash);
}
.parties {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
.item {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto 72px;
    gap: 14px;
    line-height: 2;
}
.item b { text-align: right; }
.item > :first-child {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.muted,
.row span { color: var(--g-muted); }
.row,
.total {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    line-height: 1.7;
    white-space: nowrap;
}
.row--small { font-size: 14px; }
.total {
    align-items: baseline;
    margin-top: 8px;
}
.total span {
    font-size: 18px;
    font-weight: 600;
}
.total b {
    font-size: 42px;
    font-weight: 700;
    line-height: 1.2;
    letter-spacing: -0.03em;
}

@media (max-width: 960px) {
    .receipt {
        max-width: 464px;
        margin: 0 auto -260px;
    }
}
@media (max-width: 640px) {
    .receipt {
        --slip-over: 16px;
        --slip-padding: 36px min(22px, 5vw) 14px;
        width: auto;
        margin-inline: -8px;
    }
    .number { font-size: 22px; }
    .dates { font-size: min(14px, 3.5vw); }
    .part {
        margin-top: 18px;
        padding-top: 18px;
    }
    .item { gap: 8px; }
    .row--small { font-size: min(14px, 3.6vw); }
    .total b { font-size: 34px; }
}
</style>
