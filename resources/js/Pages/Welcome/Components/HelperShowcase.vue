<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import invoiceAutoGenBust from '@/assets/helpers/invoice-auto-gen-bust.svg';
import invoiceDueReminderBust from '@/assets/helpers/invoice-due-reminder-bust.svg';
import invoiceReportBust from '@/assets/helpers/invoice-report-bust.svg';
import HelperAvatar from '@/Components/HelperAvatar.vue';
import PaperSlip from '@/Components/Guest/PaperSlip.vue';
import type { AutomatizationTypeValue } from '@/types';
import { DEMO_HELPERS } from '../Utils/demo';
import { useDemoFormat } from '../Composables/useDemoFormat';

const { t } = useI18n();
const { money, date, month } = useDemoFormat();

const BUSTS: Record<AutomatizationTypeValue, string> = {
    invoice_auto_gen: invoiceAutoGenBust,
    invoice_report: invoiceReportBust,
    invoice_due_reminder: invoiceDueReminderBust,
};

const log = computed(() => [
    {
        type: 'invoice_due_reminder' as const,
        date: new Date(2026, 11, 17),
        text: t('welcome.automations.log.invoice', { number: '20261202', client: 'Bistro Lipa' }),
        badge: t('welcome.automations.log.sent'),
        tone: 'sent',
    },
    {
        type: 'invoice_auto_gen' as const,
        date: new Date(2026, 11, 1),
        text: t('welcome.automations.log.created', { number: '20261201', client: 'Kovomont a.s.' }),
        badge: t('invoiceStatus.draft'),
        tone: 'draft',
    },
    {
        type: 'invoice_report' as const,
        date: new Date(2026, 11, 1),
        text: t('welcome.automations.log.report', { month: month(new Date(2026, 10, 1)), amount: money(4920) }),
        badge: t('welcome.automations.log.delivered'),
        tone: 'paid',
    },
]);
</script>

<template>
    <section id="automations" class="helpers" aria-labelledby="automations-title">
        <div class="guest-wrap g-section">
            <div class="g-head" data-head>
                <h2 id="automations-title" class="g-h2" data-reveal="lines">{{ t('welcome.automations.title') }}</h2>
                <p class="g-lead" data-head-lead>{{ t('welcome.automations.description') }}</p>
            </div>

            <div class="busts" aria-hidden="true" data-stagger="end">
                <img v-for="type in DEMO_HELPERS" :key="type" :src="BUSTS[type]" alt="" data-stagger-item>
            </div>

            <PaperSlip class="helpers-slip">
                <div class="columns">
                    <article v-for="type in DEMO_HELPERS" :key="type">
                        <HelperAvatar :type="type" class="small-avatar" />
                        <h3>{{ t(`welcome.automations.types.${type}.label`) }}</h3>
                        <p class="when">{{ t(`welcome.automations.types.${type}.when`) }}</p>
                        <p class="text">{{ t(`welcome.automations.types.${type}.description`) }}</p>
                    </article>
                </div>

                <div class="log">
                    <p>{{ t('welcome.automations.lastRuns') }}</p>
                    <ul>
                        <li v-for="row in log" :key="row.type">
                            <HelperAvatar :type="row.type" class="log-avatar" />
                            <span class="log-date">{{ date(row.date) }}</span>
                            <span class="log-text">{{ row.text }}</span>
                            <span class="invoice-status tag" :class="`invoice-status--${row.tone}`">{{ row.badge }}</span>
                        </li>
                    </ul>
                </div>
            </PaperSlip>
        </div>
    </section>
</template>

<style scoped>
.helpers { background: var(--color-primary-tint); }
.helpers .g-lead { color: var(--color-gray-700); }
.busts {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    margin: 44px 104px 0;
    clip-path: inset(-100px -100px 0);
}
/* The heads look out from behind the slot and rise from it. */
.busts img {
    width: 248px;
    max-width: 100%;
    height: auto;
    margin-left: 12px;
}
.helpers-slip {
    --slip-over: 48px;
    --slip-padding: 56px clamp(28px, 3.9vw, 56px) 26px;
}
.columns {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
}
article { padding-inline: 36px; }
article:first-child { padding-left: 0; }
article:last-child { padding-right: 0; }
article + article { border-left: 2px dashed var(--g-dash); }
h3 {
    font-size: 32px;
    font-weight: 700;
    line-height: 1.15;
    letter-spacing: -0.03em;
}
.when {
    margin-top: 6px;
    color: var(--g-accent);
    font-weight: 600;
}
.text {
    margin-top: 16px;
    color: var(--g-muted);
    font-size: 17px;
}
.small-avatar { display: none; }
.log {
    margin-top: 40px;
    padding-top: 28px;
    border-top: 2px dashed var(--g-dash);
}
.log p {
    margin-bottom: 12px;
    color: var(--g-muted);
    font-size: 15px;
}
.log ul {
    margin: 0;
    padding: 0;
    list-style: none;
}
.log li {
    display: grid;
    grid-template-columns: 44px 130px minmax(0, 1fr) auto;
    gap: 16px;
    align-items: center;
    padding: 12px 0;
    border-top: 1px solid var(--g-line);
    font-size: 17px;
    font-weight: 500;
}
.log-avatar {
    width: 40px;
    height: 40px;
}
.log-date {
    color: var(--g-muted);
    font-size: 15px;
    font-weight: 400;
}
.tag {
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 14px;
}

@media (max-width: 1300px) {
    .busts { margin-inline: 72px; }
    article { padding-inline: 24px; }
}
@media (max-width: 960px) {
    .busts { display: none; }
    .helpers-slip {
        --slip-over: 16px;
        --slip-padding: 36px 22px 6px;
        width: auto;
        margin: 36px -8px 0;
    }
    .columns { grid-template-columns: minmax(0, 1fr); }
    article,
    article:first-child,
    article:last-child {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr);
        column-gap: 14px;
        padding: 0;
    }
    article + article:nth-child(n) {
        margin-top: 22px;
        padding-top: 22px;
        border-top: 2px dashed var(--g-dash);
        border-left: 0;
    }
    .small-avatar {
        display: block;
        grid-row: 1 / 3;
        width: 56px;
        height: 56px;
    }
    h3 {
        align-self: end;
        font-size: 23px;
    }
    .when {
        margin-top: 2px;
        font-size: 15px;
    }
    .text {
        grid-column: 1 / -1;
        margin-top: 10px;
        font-size: 16px;
    }
    .log {
        margin-top: 24px;
        padding-top: 20px;
    }
}
@media (max-width: 640px) {
    .log li {
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 6px 12px;
        font-size: 16px;
    }
    .log-avatar { display: none; }
    .log-date { font-size: 14px; }
    .log-text {
        grid-row: 2;
        grid-column: 1 / -1;
    }
}
</style>
