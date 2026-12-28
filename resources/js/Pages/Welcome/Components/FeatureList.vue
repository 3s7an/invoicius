<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import ClientAvatar from '@/Components/ClientAvatar.vue';
import InvoiceStatusBadge from '@/Components/InvoiceStatusBadge.vue';
import InvoiceFormPreview from './InvoiceFormPreview.vue';
import { DEMO_CLIENTS, DEMO_INVOICE, DEMO_INVOICES, DEMO_SUMMARY, DEMO_SUPPLIER, invoiceTotals } from '../Utils/demo';
import { useDemoFormat } from '../Composables/useDemoFormat';

const { t } = useI18n();
const { money, date } = useDemoFormat();

const { total } = invoiceTotals(DEMO_INVOICE.items);
</script>

<template>
    <section id="features" class="guest-wrap g-section features" aria-labelledby="features-title">
        <div class="g-head" data-head>
            <h2 id="features-title" class="g-h2" data-reveal="lines">{{ t('welcome.features.title') }}</h2>
            <p class="g-lead" data-head-lead>{{ t('welcome.features.description') }}</p>
        </div>

        <article class="lead-feature" data-aos="fade-up">
            <div>
                <h3>{{ t('welcome.features.invoice.title') }}</h3>
                <p>{{ t('welcome.features.invoice.description') }}</p>
            </div>
            <InvoiceFormPreview />
        </article>

        <div class="quarters">
            <article>
                <div>
                    <h3>{{ t('welcome.features.clients.title') }}</h3>
                    <p>{{ t('welcome.features.clients.description') }}</p>
                </div>
                <div aria-hidden="true">
                    <div v-for="client in DEMO_CLIENTS.slice(0, 3)" :key="client.name" class="line">
                        <ClientAvatar :name="client.name" class="avatar" />
                        <span class="line-name">
                            <b>{{ client.name }}</b>
                            <small>{{ t('welcome.features.clients.invoiceCount', { count: client.invoices }) }}</small>
                        </span>
                        <b>{{ money(client.turnover) }}</b>
                    </div>
                </div>
            </article>

            <article>
                <div>
                    <h3>{{ t('welcome.features.payment.title') }}</h3>
                    <p>{{ t('welcome.features.payment.description') }}</p>
                </div>
                <dl aria-hidden="true">
                    <div><dt>{{ t('welcome.invoicePreview.amount') }}</dt><dd>{{ money(total) }}</dd></div>
                    <div><dt>{{ t('welcome.invoicePreview.due') }}</dt><dd>{{ date(DEMO_INVOICE.dueAt) }}</dd></div>
                    <div class="full"><dt>{{ t('welcome.invoicePreview.variableSymbol') }}</dt><dd>{{ DEMO_INVOICE.number }}</dd></div>
                    <div class="full"><dt>IBAN</dt><dd>{{ DEMO_SUPPLIER.iban }}</dd></div>
                </dl>
            </article>

            <article>
                <div>
                    <h3>{{ t('welcome.features.dashboard.title') }}</h3>
                    <p>{{ t('welcome.features.dashboard.description') }}</p>
                </div>
                <div aria-hidden="true">
                    <div class="overdue">
                        <span>
                            {{ t('dashboard.summary.overdue') }}
                            <small>{{ t('welcome.features.dashboard.overdueCount', DEMO_SUMMARY.overdueCount) }}</small>
                        </span>
                        <strong>{{ money(DEMO_SUMMARY.overdue) }}</strong>
                    </div>
                    <b class="caption">{{ t('dashboard.recentInvoices.title') }}</b>
                    <div v-for="invoice in DEMO_INVOICES.slice(0, 3)" :key="invoice.number" class="line line--ruled">
                        <span class="line-name">
                            <b>{{ invoice.client }}</b>
                            <small>{{ invoice.number }} · {{ t('welcome.features.dashboard.due', { date: date(invoice.dueAt) }) }}</small>
                        </span>
                        <b>{{ money(invoice.amount) }}</b>
                    </div>
                </div>
            </article>

            <article>
                <div>
                    <h3>{{ t('welcome.features.lifecycle.title') }}</h3>
                    <p>{{ t('welcome.features.lifecycle.description') }}</p>
                </div>
                <div>
                    <div class="flow" aria-hidden="true">
                        <InvoiceStatusBadge code="draft" class="status" />
                        <span class="arrow" />
                        <InvoiceStatusBadge code="sent" class="status" />
                        <span class="stem" />
                        <div class="fork">
                            <div><span class="arrow" /><InvoiceStatusBadge code="paid" class="status" /></div>
                            <div><span class="arrow" /><InvoiceStatusBadge code="overdue" class="status" /></div>
                        </div>
                    </div>
                    <p class="flow-note">{{ t('welcome.features.lifecycle.note') }}</p>
                </div>
            </article>
        </div>
    </section>
</template>

<style scoped>
.features { padding-bottom: 56px; }
h3 {
    font-size: 30px;
    font-weight: 700;
    line-height: 1.15;
    letter-spacing: -0.025em;
}
article p {
    max-width: 520px;
    margin-top: 12px;
    color: var(--g-muted);
    font-size: 17px;
}
small {
    display: block;
    color: var(--g-muted);
    font-size: 14px;
    font-weight: 400;
}

.lead-feature {
    display: grid;
    grid-template-columns: minmax(0, 390fr) minmax(0, 900fr);
    gap: clamp(32px, 3.9vw, 56px);
    align-items: center;
    padding: 56px 0 64px;
}
.lead-feature h3 { font-size: 44px; }

.quarters {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
}
.quarters article {
    --gap: clamp(24px, 3.9vw, 56px);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 36px;
    padding: 56px var(--gap) 56px 0;
    border-top: 2px dashed var(--g-dash);
}
.quarters article:nth-child(even) {
    padding-right: 0;
    padding-left: var(--gap);
    border-left: 2px dashed var(--g-dash);
}

.line {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 12px 0;
    font-size: 17px;
}
.line + .line,
.line--ruled { border-top: 1px solid var(--g-line); }
.line b {
    font-weight: 600;
    line-height: 1.35;
    white-space: nowrap;
}
.line-name { flex: 1; }
.avatar {
    width: 48px;
    height: 48px;
}

dl {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px 16px;
    margin: 0;
}
dt {
    color: var(--g-muted);
    font-size: 15px;
}
dd {
    margin: 2px 0 0;
    font-size: 24px;
    font-weight: 700;
    line-height: 1.3;
    letter-spacing: -0.02em;
    white-space: nowrap;
}
.full { grid-column: 1 / -1; }

.overdue {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 20px;
    padding: 14px 18px;
    border-radius: 12px;
    background: var(--status-overdue-soft);
    color: var(--status-overdue-text);
    font-size: 17px;
    font-weight: 600;
}
.overdue small {
    color: inherit;
    font-weight: 500;
}
.overdue strong {
    font-size: 22px;
    letter-spacing: -0.02em;
    white-space: nowrap;
}
.caption {
    display: block;
    margin-bottom: 8px;
    font-size: 15px;
    font-weight: 600;
}

/* draft → awaiting → paid or overdue */
.flow {
    --wire: 2px dashed var(--color-gray-400);
    display: grid;
    justify-items: center;
    padding: 24px 12px;
    border-radius: 20px;
    background: var(--g-soft);
}
.status {
    padding: 8px 16px;
    font-size: 16px;
    font-weight: 500;
}
.arrow {
    position: relative;
    display: block;
    width: 2px;
    height: 32px;
    margin: 2px auto;
    border-left: var(--wire);
}
.arrow::after {
    content: "";
    position: absolute;
    bottom: 1px;
    left: -6px;
    width: 9px;
    height: 9px;
    border: solid var(--color-gray-600);
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
}
.stem {
    height: 20px;
    margin-top: 2px;
    border-left: var(--wire);
}
.fork {
    position: relative;
    display: grid;
    grid-template-columns: 1fr 1fr;
    width: 100%;
    text-align: center;
}
.fork::before {
    content: "";
    position: absolute;
    top: 0;
    right: 25%;
    left: 25%;
    border-top: var(--wire);
}
.fork .arrow { height: 26px; }
.flow-note { margin-top: 24px; }

@media (max-width: 1300px) {
    .lead-feature {
        grid-template-columns: minmax(0, 1fr);
        gap: 36px;
    }
}
@media (max-width: 960px) {
    .quarters { grid-template-columns: minmax(0, 1fr); }
    .quarters article,
    .quarters article:nth-child(even) {
        gap: 24px;
        padding: 36px 0;
        border-left: 0;
    }
}
@media (max-width: 640px) {
    .features { padding-bottom: 40px; }
    .lead-feature {
        gap: 24px;
        padding: 36px 0;
    }
    h3,
    .lead-feature h3 { font-size: 25px; }
    article p,
    .line,
    .overdue { font-size: 16px; }
    .overdue { padding-inline: 14px; }
    .overdue strong { font-size: 20px; }
    dd { font-size: min(19px, 4.9vw); }
}
</style>
