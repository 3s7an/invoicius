<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import PaperSlip from '@/Components/Guest/PaperSlip.vue';
import { DEMO_INVOICE, DEMO_SUPPLIER, invoiceTotals } from '../Utils/demo';
import { useDemoFormat } from '../Composables/useDemoFormat';

const { t } = useI18n();
const { money, amount, date } = useDemoFormat();

const totals = invoiceTotals(DEMO_INVOICE.items);
const parties = [
    { label: 'supplier', ...DEMO_SUPPLIER },
    { label: 'customer', ...DEMO_INVOICE.customer },
];
</script>

<template>
    <section class="hero" aria-labelledby="hero-title">
        <div class="guest-wrap hero-grid">
            <div class="hero-text">
                <p class="eyebrow" data-intro>{{ t('welcome.hero.eyebrow') }}</p>
                <h1 id="hero-title" data-reveal="lines" data-reveal-instant>{{ t('welcome.hero.title') }}</h1>
                <p class="subtitle" data-intro>{{ t('welcome.hero.subtitle') }}</p>
                <div class="actions" data-intro>
                    <Link :href="route('register')" class="g-pill g-pill--dark">
                        {{ t('welcome.nav.register') }}
                        <i class="pi pi-arrow-right" aria-hidden="true" />
                    </Link>
                    <Link :href="route('login')" class="g-pill g-pill--line">
                        {{ t('welcome.nav.login') }}
                    </Link>
                </div>
                <p class="note" data-intro>{{ t('welcome.hero.note') }}</p>
            </div>

            <PaperSlip class="receipt" aria-hidden="true" data-intro>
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
        </div>
    </section>
</template>

<style scoped>
.hero {
    position: relative;
    z-index: 1;
    background: var(--g-green);
    color: var(--g-dark);
}
.hero-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) clamp(384px, 32.23vw, 464px);
    gap: clamp(24px, 2.2vw, 32px);
    padding-top: 78px;
}
.hero-text {
    align-self: center;
    padding: 6px 0 32px;
}
.eyebrow {
    font-size: 19px;
    font-weight: 600;
}
h1 {
    max-width: 7.2em;
    margin: 18px 0 0 -0.033em;
    font-size: clamp(66px, calc(11.54vw - 46.2px), 120px);
    font-weight: 700;
    line-height: 0.98;
    letter-spacing: -0.045em;
}
.subtitle {
    max-width: 600px;
    margin-top: 28px;
    font-size: 20px;
}
.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 32px;
}
.note {
    margin-top: 28px;
    font-weight: 500;
}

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
    .hero-grid {
        grid-template-columns: minmax(0, 1fr);
        padding-top: 32px;
    }
    h1 { font-size: min(112px, 11.7vw); }
    .receipt {
        max-width: 464px;
        margin: 0 auto -260px;
    }
}
@media (max-width: 640px) {
    .hero-grid { padding-top: 12px; }
    .eyebrow,
    .note { font-size: 15px; }
    h1 {
        margin-top: 12px;
        line-height: 1.02;
        letter-spacing: -0.04em;
    }
    .subtitle {
        margin-top: 18px;
        font-size: 17px;
    }
    .actions {
        display: grid;
        gap: 10px;
        margin-top: 24px;
    }
    .note { margin-top: 18px; }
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
