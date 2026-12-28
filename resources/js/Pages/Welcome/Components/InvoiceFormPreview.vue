<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import { DEMO_MIXED_INVOICE as INVOICE, DEMO_SUPPLIER, invoiceTotals } from '../Utils/demo';
import { useDemoFormat } from '../Composables/useDemoFormat';

const { t } = useI18n();
const { money, amount, date } = useDemoFormat();

const totals = invoiceTotals(INVOICE.items);
const parties = [
    { label: 'supplier', ...DEMO_SUPPLIER },
    { label: 'customer', ...INVOICE.customer },
];
const withVat = (price: number, rate: number) => price * (1 + rate / 100);
</script>

<template>
    <!-- A picture of the form and of the PDF it makes; the text next to it says the same. -->
    <div class="pair" aria-hidden="true">
        <div class="form">
            <b class="label">{{ t('welcome.invoicePreview.number') }}</b>
            <span class="box box--number">{{ INVOICE.number }}</span>

            <div class="grid labels">
                <b>{{ t('welcome.invoicePreview.item') }}</b>
                <b>{{ t('welcome.invoicePreview.vat') }}</b>
                <b class="right">{{ t('welcome.invoicePreview.unitPrice') }}</b>
            </div>
            <div v-for="item in INVOICE.items" :key="item.key" class="grid">
                <span class="box"><span class="cut">{{ t(`welcome.invoicePreview.items.${item.key}`) }}</span></span>
                <span class="box">{{ item.vatRate }} % <i class="pi pi-chevron-down" /></span>
                <span class="box box--right">{{ amount(item.unitPrice) }}</span>
            </div>

            <div class="sums">
                <div><span>{{ t('welcome.invoicePreview.base') }}</span><span>{{ money(totals.base) }}</span></div>
                <div><span>{{ t('welcome.invoicePreview.vat') }}</span><span>{{ money(totals.vat) }}</span></div>
                <div class="sum"><b>{{ t('welcome.invoicePreview.grandTotal') }}</b><strong>{{ money(totals.total) }}</strong></div>
            </div>
        </div>

        <div class="pdf">
            <div class="pdf-head"><b>{{ DEMO_SUPPLIER.name }}</b><strong>{{ INVOICE.number }}</strong></div>
            <div class="pdf-parties">
                <div v-for="party in parties" :key="party.label">
                    <span>{{ t(`welcome.invoicePreview.${party.label}`) }}</span>
                    <b>{{ party.name }}</b>
                    <span>{{ t('welcome.invoicePreview.companyId', { id: party.companyId }) }}</span>
                </div>
            </div>
            <div class="pdf-dates">
                <div><span>{{ t('welcome.invoicePreview.issuedShort') }}</span><b>{{ date(INVOICE.issuedAt) }}</b></div>
                <div><span>{{ t('welcome.invoicePreview.dueShort') }}</span><b>{{ date(INVOICE.dueAt) }}</b></div>
                <div><span>{{ t('welcome.invoicePreview.variableSymbolShort') }}</span><b>{{ INVOICE.number }}</b></div>
            </div>
            <div class="pdf-row pdf-row--head">
                <span>{{ t('welcome.invoicePreview.item') }}</span>
                <span>{{ t('welcome.invoicePreview.vat') }}</span>
                <span>{{ t('welcome.invoicePreview.net') }}</span>
                <span>{{ t('welcome.invoicePreview.total') }}</span>
            </div>
            <div v-for="item in INVOICE.items" :key="item.key" class="pdf-row">
                <b>{{ t(`welcome.invoicePreview.items.${item.key}`) }}</b>
                <span>{{ item.vatRate }} %</span>
                <span>{{ amount(item.unitPrice) }}</span>
                <b>{{ amount(withVat(item.unitPrice, item.vatRate)) }}</b>
            </div>
            <div class="pdf-sums">
                <div><span>{{ t('welcome.invoicePreview.base') }}</span><b>{{ money(totals.base) }}</b></div>
                <div v-for="row in totals.vatRows" :key="row.rate">
                    <span>{{ t('welcome.invoicePreview.vatRate', { rate: row.rate }) }}</span><b>{{ money(row.amount) }}</b>
                </div>
            </div>
            <div class="pdf-total"><b>{{ t('welcome.invoicePreview.grandTotal') }}</b><strong>{{ money(totals.total) }}</strong></div>
            <div class="pdf-foot"><span>IBAN</span><b>{{ DEMO_SUPPLIER.iban }}</b></div>
        </div>
    </div>
</template>

<style scoped>
.pair {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 348px);
    align-items: center;
}

/* form */
.form {
    padding: 28px 56px 28px 28px;
    border-radius: 20px;
    background: var(--g-tray);
}
.label,
.labels {
    font-size: 14px;
    font-weight: 600;
    white-space: nowrap;
}
.label {
    display: block;
    margin-bottom: 6px;
}
.box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-width: 0;
    height: 48px;
    padding: 0 14px;
    border: 1px solid var(--color-gray-400);
    border-radius: 12px;
    background: #ffffff;
    white-space: nowrap;
}
.box--number { max-width: 260px; }
.box--right { justify-content: flex-end; }
.box i {
    color: var(--g-muted);
    font-size: 12px;
}
.cut {
    overflow: hidden;
    text-overflow: ellipsis;
}
.grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 92px 100px;
    gap: 10px;
    margin-top: 10px;
}
.grid b { font-weight: 600; }
.labels { margin: 18px 0 -4px; }
.right { text-align: right; }
.sums {
    margin-top: 20px;
    padding-top: 14px;
    border-top: 2px dashed #9db5a9;
    font-size: 15px;
    line-height: 1.7;
}
.sums div {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 12px;
}
.sum { margin-top: 4px; }
.sum b {
    font-size: 17px;
    font-weight: 600;
}
.sum strong {
    font-size: 28px;
    line-height: 1.3;
    letter-spacing: -0.03em;
    white-space: nowrap;
}

/* finished PDF, A4 */
.pdf {
    display: flex;
    flex-direction: column;
    width: calc(100% + 28px);
    margin-left: -28px;
    padding: 26px 24px 22px;
    aspect-ratio: 210 / 297;
    border-radius: 8px;
    background: #ffffff;
    box-shadow: 0 0 0 1px var(--color-line), 0 24px 48px -16px rgb(6 61 47 / 0.45);
    font-size: 11px;
}
.pdf span { color: var(--g-muted); }
.pdf-head,
.pdf-total,
.pdf-foot,
.pdf-sums div {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 10px;
    white-space: nowrap;
}
.pdf-head b { font-size: 13px; }
.pdf-head strong { font-size: 19px; }
.pdf-parties {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-top: 18px;
}
.pdf-parties > div,
.pdf-dates > div { display: grid; }
.pdf-parties b { font-size: 12px; }
.pdf-dates {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    margin-top: 16px;
    padding: 8px 10px;
    border-radius: 8px;
    background: #dff5ea;
    white-space: nowrap;
}
.pdf-dates span {
    color: var(--color-gray-700);
    font-size: 10px;
}
.pdf-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 30px 52px 52px;
    gap: 6px;
    padding: 7px 0;
    border-bottom: 1px solid var(--g-line);
}
.pdf-row--head {
    margin-top: 18px;
    padding: 0 0 5px;
    border-color: var(--g-ink);
    font-size: 10px;
}
.pdf-row b { font-weight: 600; }
.pdf-row > :nth-child(n + 3) { text-align: right; }
.pdf-sums {
    width: 58%;
    margin: 14px 0 0 auto;
}
.pdf-total { margin-top: 8px; }
.pdf-total b { font-size: 13px; }
.pdf-total strong {
    font-size: 24px;
    line-height: 1.2;
    letter-spacing: -0.03em;
}
.pdf-foot {
    margin-top: auto;
    padding-top: 10px;
    border-top: 1px solid var(--g-dash);
}

@media (max-width: 1300px) {
    .pair { grid-template-columns: minmax(0, 1fr) minmax(0, 400px); }
}
@media (max-width: 960px) {
    .pair { grid-template-columns: minmax(0, 1fr); }
    .form { padding: 18px 14px 44px; }
    .pdf {
        width: 92%;
        max-width: 380px;
        margin: -26px auto 0;
    }
}
@media (max-width: 640px) {
    .pdf { max-width: 330px; }
    .grid {
        grid-template-columns: minmax(0, 1fr) 68px 72px;
        gap: 6px;
    }
    .box {
        padding: 0 min(12px, 2.7vw);
        font-size: clamp(13px, 3.6vw, 14px);
    }
    .box--number { max-width: none; }
}
</style>
