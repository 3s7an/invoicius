<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from '@/Components/AppIcon.vue';
import BrandMark from '@/Components/BrandMark.vue';
import ClientAvatar from '@/Components/ClientAvatar.vue';
import HelperAvatar from '@/Components/HelperAvatar.vue';
import InvoiceStatusBadge from '@/Components/InvoiceStatusBadge.vue';
import { DEMO_CLAUDE_INVOICE, DEMO_CLIENTS, DEMO_HELPERS, DEMO_INVOICES, DEMO_NEXT_RUN, DEMO_SUMMARY, DEMO_SUPPLIER } from '../Utils/demo';
import { useDemoFormat } from '../Composables/useDemoFormat';
import type { GuestPageProps } from '@/types/inertia';

const { t } = useI18n();
const { money, date } = useDemoFormat();
const page = usePage<GuestPageProps>();

/** The main reasons to use the app, in this order. */
const TABS = ['dashboard', 'recipients', 'invoices', 'automatizations'] as const;
/** The menu in the picture, in the order of the real one. */
const MENU = ['dashboard', 'invoices', 'recipients', 'automatizations'] as const;
type Tab = (typeof TABS)[number];

/** With the MCP server on, the invoices are about Claude. */
const withClaude = computed(() => page.props.mcp_enabled);
const textKey = (tab: Tab) => (tab === 'invoices' && withClaude.value ? 'claude' : tab);
const listedInvoices = computed(() => (withClaude.value ? [DEMO_CLAUDE_INVOICE, ...DEMO_INVOICES.slice(0, 4)] : DEMO_INVOICES));

/** The green button in the corner, the same as on the real page. */
const ACTIONS: Record<Tab, string> = {
    dashboard: 'invoices.newInvoice',
    invoices: 'invoices.newInvoice',
    recipients: 'recipients.newClient',
    automatizations: 'automatizations.newAutomatization',
};
const SUMMARY = ['paid', 'awaiting', 'overdue'] as const;

const total = DEMO_SUMMARY.paid + DEMO_SUMMARY.awaiting + DEMO_SUMMARY.overdue;
const paidInvoice = DEMO_INVOICES.find((invoice) => invoice.status === 'paid')!;
const overdueInvoice = DEMO_INVOICES.find((invoice) => invoice.status === 'overdue')!;

const current = ref<Tab>('dashboard');
const tabs = ref<HTMLButtonElement[]>([]);

function move(step: number) {
    const index = (TABS.indexOf(current.value) + step + TABS.length) % TABS.length;

    current.value = TABS[index];
    tabs.value[index].focus();
}
</script>

<template>
    <section id="features" aria-labelledby="features-title">
        <div class="guest-wrap g-section">
            <div class="g-head" data-head>
                <h2 id="features-title" class="g-h2" data-reveal="lines">{{ t('welcome.features.title') }}</h2>
                <p class="g-lead" data-head-lead>{{ t('welcome.features.description') }}</p>
            </div>

            <div
                class="tabs"
                role="tablist"
                :aria-label="t('welcome.preview.label')"
                @keydown.right.prevent="move(1)"
                @keydown.left.prevent="move(-1)"
            >
                <button
                    v-for="tab in TABS"
                    :id="`preview-tab-${tab}`"
                    ref="tabs"
                    :key="tab"
                    type="button"
                    role="tab"
                    aria-controls="preview-panel"
                    :aria-selected="tab === current"
                    :tabindex="tab === current ? 0 : -1"
                    @click="current = tab"
                >
                    <AppIcon :name="tab" class="tab-icon" />
                    <b>{{ t(`welcome.preview.tabs.${textKey(tab)}`) }}</b>
                    <span>{{ t(`welcome.preview.texts.${textKey(tab)}`) }}</span>
                </button>
            </div>

            <div id="preview-panel" class="stage" role="tabpanel" :aria-labelledby="`preview-tab-${current}`" data-aos="fade-up">
                <p class="sr-only">{{ t(`welcome.preview.alt.${current}`) }}</p>

                <div class="app" aria-hidden="true">
                    <div class="side">
                        <div class="side-brand"><BrandMark class="side-mark" />Invoicius</div>
                        <div v-for="tab in MENU" :key="tab" class="side-item" :class="{ 'side-item--on': tab === current }">
                            <AppIcon :name="tab" tone="dark" class="tab-icon" />
                            {{ t(`nav.${tab}`) }}
                        </div>
                    </div>

                    <div class="page">
                        <div class="page-head">
                            <div>
                                <b>{{ t(`nav.${current}`) }}</b>
                                <span v-if="current === 'dashboard'">{{ t('dashboard.welcomeBack', { name: DEMO_SUPPLIER.name }) }}</span>
                            </div>
                            <span class="action"><i class="pi pi-plus" />{{ t(ACTIONS[current]) }}</span>
                        </div>

                        <div v-if="current === 'dashboard'" class="dashboard">
                            <div class="stack">
                                <div class="panel">
                                    <span class="muted">{{ t('dashboard.summary.total') }}</span>
                                    <strong>{{ money(total) }}</strong>
                                    <div class="chart">
                                        <i v-for="key in SUMMARY" :key="key" :class="`is-${key}`" :style="{ flexGrow: DEMO_SUMMARY[key] }" />
                                    </div>
                                    <div class="legend">
                                        <div v-for="key in SUMMARY" :key="key">
                                            <span class="muted"><i :class="`is-${key}`" />{{ t(`dashboard.summary.${key}`) }}</span>
                                            <b>{{ money(DEMO_SUMMARY[key]) }}</b>
                                        </div>
                                    </div>
                                </div>
                                <div class="panel panel--recent">
                                    <h3>{{ t('dashboard.recentInvoices.title') }}</h3>
                                    <div v-for="invoice in DEMO_INVOICES.slice(0, 3)" :key="invoice.number" class="line">
                                        <ClientAvatar :name="invoice.client" class="line-avatar" />
                                        <span class="line-name"><b>{{ invoice.client }}</b><small>{{ invoice.number }} · {{ date(invoice.issuedAt) }}</small></span>
                                        <InvoiceStatusBadge :code="invoice.status" class="line-status" />
                                        <b class="line-amount">{{ money(invoice.amount) }}</b>
                                    </div>
                                </div>
                            </div>
                            <div class="stack">
                                <div class="guard">
                                    <HelperAvatar type="invoice_due_reminder" class="guard-avatar" />
                                    <span>{{ t('dashboard.guard.title') }}</span>
                                    <strong>{{ money(DEMO_SUMMARY.overdue) }}</strong>
                                    <span class="guard-text">{{ t('dashboard.guard.overdue', DEMO_SUMMARY.overdueCount) }}</span>
                                </div>
                                <div class="panel panel--helpers">
                                    <h3>{{ t('dashboard.helpers.title') }}</h3>
                                    <div v-for="type in DEMO_HELPERS" :key="type" class="line">
                                        <HelperAvatar :type="type" class="h-12 w-12" />
                                        <span class="line-name">
                                            <b>{{ t(`welcome.automations.types.${type}.label`) }}</b>
                                            <small>{{ type === 'invoice_due_reminder' ? t('dashboard.helpers.active') : t('dashboard.helpers.next', { date: date(DEMO_NEXT_RUN) }) }}</small>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else-if="current === 'invoices'" class="panel">
                            <div v-for="invoice in listedInvoices" :key="invoice.number" class="line line--tall">
                                <ClientAvatar :name="invoice.client" class="line-avatar" />
                                <span class="line-name"><b>{{ invoice.client }}</b><small>{{ invoice.number }} · {{ date(invoice.issuedAt) }}</small></span>
                                <InvoiceStatusBadge :code="invoice.status" class="line-status" />
                                <b class="line-amount">{{ money(invoice.amount) }}</b>
                            </div>
                        </div>

                        <div v-else-if="current === 'recipients'" class="panel">
                            <div v-for="client in DEMO_CLIENTS" :key="client.name" class="line line--tall">
                                <ClientAvatar :name="client.name" class="line-avatar" />
                                <span class="line-name"><b>{{ client.name }}</b><small>{{ t('welcome.preview.invoiceCount', { count: client.invoices }) }}</small></span>
                                <b class="line-amount">{{ money(client.turnover) }}</b>
                            </div>
                        </div>

                        <div v-else class="panel">
                            <div v-for="type in DEMO_HELPERS" :key="type" class="line line--tall">
                                <HelperAvatar :type="type" class="h-14 w-14" />
                                <span class="line-name">
                                    <b>{{ t(`welcome.automations.types.${type}.label`) }}</b>
                                    <small>{{ t(`dashboard.helpers.hints.${type}`) }}</small>
                                </span>
                                <span class="active">{{ t('dashboard.helpers.active') }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="current === 'dashboard'" class="floats" aria-hidden="true">
                    <div class="float float--paid">
                        <span class="float-icon"><i class="pi pi-check" /></span>
                        <span><b>{{ paidInvoice.number }} · {{ paidInvoice.client }}</b><small>{{ t('invoiceStatus.paid') }} · {{ money(paidInvoice.amount) }}</small></span>
                    </div>
                    <div class="float float--reminder">
                        <HelperAvatar type="invoice_due_reminder" class="h-11 w-11" />
                        <span><b>{{ t('welcome.preview.reminder') }}</b><small>{{ overdueInvoice.client }} · {{ t('welcome.preview.reminderDue') }}</small></span>
                    </div>
                </div>
                <div v-else-if="current === 'invoices' && withClaude" class="floats" aria-hidden="true">
                    <div class="float float--reminder">
                        <span class="float-icon"><i class="pi pi-comment" /></span>
                        <span><b>{{ t('welcome.preview.claudeDraft') }}</b><small>{{ DEMO_CLAUDE_INVOICE.number }} · {{ DEMO_CLAUDE_INVOICE.client }}</small></span>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
/* Each tab says what the page is for, so the picture below needs no more text. */
.tabs {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-top: 56px;
}
.tabs button {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr);
    align-content: start;
    align-items: center;
    gap: 8px 12px;
    padding: 20px;
    border: 2px solid var(--color-line);
    border-radius: 20px;
    background: #ffffff;
    text-align: left;
    cursor: pointer;
    transition: border-color 0.2s ease;
}
.tabs button:hover { border-color: var(--color-gray-400); }
.tabs button[aria-selected="true"] { border-color: var(--g-dark); }
.tabs b {
    font-size: 21px;
    font-weight: 700;
    line-height: 1.2;
    letter-spacing: -0.02em;
}
.tabs span {
    grid-column: 1 / -1;
    color: var(--g-muted);
    font-size: 16px;
    line-height: 1.45;
}
.tab-icon {
    flex-shrink: 0;
    width: 22px;
    height: 22px;
}
.tabs .tab-icon {
    width: 28px;
    height: 28px;
}

/* the app, drawn with sample data */
.stage {
    position: relative;
    margin-top: 28px;
}
.app {
    display: flex;
    gap: 28px;
    height: 660px;
    padding: 14px;
    border-radius: 32px;
    background: var(--g-tray);
    overflow: hidden;
}
.side {
    display: grid;
    align-content: start;
    gap: 4px;
    flex-shrink: 0;
    width: 232px;
    padding: 22px 12px;
    border-radius: 26px;
    background: var(--g-forest);
    color: var(--g-on-dark);
}
.side-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 0 14px 18px;
    color: #ffffff;
    font-size: 19px;
    font-weight: 700;
}
.side-mark {
    --brand-mark: var(--g-green);
    --brand-letter: var(--g-forest);
    width: 26px;
    height: 26px;
}
.side-item {
    display: flex;
    align-items: center;
    gap: 12px;
    height: 46px;
    padding: 0 14px;
    border-radius: 12px;
    font-weight: 500;
}
.side-item--on {
    background: var(--color-sidebar-active);
    color: #ffffff;
}
.page {
    flex: 1;
    min-width: 0;
    padding: 14px 14px 0 0;
}
.page-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    min-height: 65px;
    margin-bottom: 22px;
}
.page-head b {
    display: block;
    font-size: 34px;
    line-height: 1.2;
    letter-spacing: -0.02em;
}
.page-head div span { color: var(--g-muted); }
.action {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    flex-shrink: 0;
    height: 48px;
    padding: 0 22px;
    border-radius: 999px;
    background: var(--g-accent);
    color: #ffffff;
    font-weight: 600;
    white-space: nowrap;
}
.action i { font-size: 14px; }
.dashboard {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 354px;
    gap: 16px;
    align-items: start;
}
.stack {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 16px;
}
.panel,
.guard {
    padding: 24px 28px;
    border-radius: 20px;
}
.panel {
    border: 1px solid var(--color-line);
    background: #ffffff;
}
.panel h3 {
    margin-bottom: 6px;
    font-size: 20px;
    font-weight: 700;
}
.panel strong {
    display: block;
    font-size: 52px;
    line-height: 1.15;
    letter-spacing: -0.035em;
    white-space: nowrap;
}
.muted { color: var(--g-muted); }
.chart {
    display: flex;
    gap: 4px;
    margin: 18px 0 16px;
    border-radius: 999px;
    overflow: hidden;
}
.chart i {
    flex-basis: 0;
    height: 16px;
    border-radius: 4px;
}
.is-paid { background: var(--status-paid); }
.is-awaiting { background: var(--status-awaiting); }
.is-overdue { background: var(--status-overdue); }
.legend {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    white-space: nowrap;
}
.legend span {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
}
.legend i {
    width: 10px;
    height: 10px;
    border-radius: 4px;
}
.legend b { font-size: 18px; }
.guard {
    padding: 28px;
    background: var(--g-forest);
    color: var(--g-on-dark);
}
.guard-avatar {
    float: right;
    width: 60px;
    height: 60px;
}
.guard-text { font-size: 15px; }
.guard strong {
    display: block;
    margin-bottom: 8px;
    color: #ffffff;
    font-size: 32px;
    line-height: 1.3;
    white-space: nowrap;
}
.line {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 10px 0;
}
.line--tall { padding: 17px 0; }
.line--tall + .line--tall { border-top: 1px solid var(--g-line); }
.line-avatar {
    width: 48px;
    height: 48px;
}
.line-name {
    flex: 1;
    min-width: 0;
}
.line-name b {
    display: block;
    font-size: 17px;
    font-weight: 600;
    line-height: 1.35;
}
.line-name small {
    display: block;
    color: var(--g-muted);
    font-size: 14px;
}
.line-amount {
    min-width: 104px;
    font-size: 17px;
    font-weight: 600;
    text-align: right;
    white-space: nowrap;
}
.active {
    padding: 4px 12px;
    border-radius: 999px;
    background: var(--color-primary-tint);
    color: var(--g-accent-hover);
    font-size: 14px;
    font-weight: 600;
}

/* small notices over the edge of the picture */
.float {
    position: absolute;
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 22px 14px 14px;
    border-radius: 20px;
    background: #ffffff;
    box-shadow: 0 0 0 1px var(--color-line), 0 18px 40px -18px rgb(6 61 47 / 0.5);
    line-height: 1.4;
}
.float b {
    display: block;
    font-weight: 600;
}
.float small {
    color: var(--g-muted);
    font-size: 14px;
}
.float-icon {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    border-radius: 999px;
    background: var(--status-paid-soft);
    color: var(--status-paid-text);
}
.float--paid {
    bottom: 40px;
    left: -24px;
}
.float--reminder {
    right: 40px;
    bottom: -28px;
}

@media (max-width: 1500px) {
    .float--paid { left: calc(var(--g-pad) * -0.5); }
}
@media (max-width: 1300px) {
    .app { gap: 20px; }
    .side { width: 196px; }
    .dashboard { grid-template-columns: minmax(0, 1fr) 300px; }
}
@media (max-width: 1160px) {
    .side,
    .float--paid { display: none; }
    .app { padding-left: 28px; }
}
@media (max-width: 960px) {
    .tabs { grid-template-columns: 1fr 1fr; }
    .app { height: auto; }
    .dashboard { grid-template-columns: minmax(0, 1fr); }
    .floats { display: none; }
    .page { padding-bottom: 14px; }
}
@media (max-width: 640px) {
    .tabs {
        gap: 8px;
        margin-top: 32px;
    }
    .tabs button {
        gap: 6px 8px;
        padding: 14px;
        border-radius: 16px;
    }
    .tabs b { font-size: 17px; }
    .tabs span { font-size: 14px; }
    .tabs .tab-icon {
        width: 22px;
        height: 22px;
    }
    .stage { margin: 20px -12px 0; }
    .app {
        padding: 12px;
        border-radius: 26px;
    }
    .page { padding: 0; }
    .page-head,
    .panel--helpers,
    .line-avatar { display: none; }
    .stack,
    .dashboard { gap: 10px; }
    .panel { padding: 20px min(20px, 4.6vw); }
    .panel h3 { font-size: 19px; }
    .panel strong { font-size: 38px; }
    .legend { gap: 5px; }
    .legend span {
        gap: 5px;
        font-size: min(12px, 3.1vw);
    }
    .legend b { font-size: min(15px, 3.8vw); }
    .guard { padding: 24px; }
    .dashboard .stack { display: contents; }
    .guard { order: 1; }
    .panel--recent { order: 2; }
    .line:has(.line-status) {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 4px 12px;
    }
    .line-status {
        grid-row: 2;
        justify-self: start;
    }
    .line:has(.line-status) .line-amount { grid-row: 1 / 3; grid-column: 2; }
    .line-amount { min-width: 0; }
    .line-name b,
    .line-amount { font-size: 16px; }
}
</style>
