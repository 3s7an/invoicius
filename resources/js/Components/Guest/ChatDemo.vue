<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import PaperSlip from '@/Components/Guest/PaperSlip.vue';

/** A sample conversation with Claude that ends with an invoice. */
const { t } = useI18n();
</script>

<template>
    <PaperSlip class="chat">
        <figure>
            <figcaption>{{ t('ai.chat.label') }}</figcaption>

            <p class="mine"><span class="sr-only">{{ t('ai.chat.you') }}: </span>{{ t('ai.chat.ask') }}</p>
            <div class="reply">
                <b>Claude</b>
                <p>{{ t('ai.chat.summary') }}</p>
            </div>
            <p class="mine"><span class="sr-only">{{ t('ai.chat.you') }}: </span>{{ t('ai.chat.agree') }}</p>
            <div class="reply">
                <b>Claude</b>
                <p>{{ t('ai.chat.done') }}</p>
            </div>

            <div class="invoice">
                <div>
                    <span class="number">{{ t('ai.chat.invoice', { number: '20261227' }) }}</span>
                    <span class="invoice-status tag invoice-status--draft">{{ t('invoiceStatus.draft') }}</span>
                </div>
                <div>
                    <span class="client">Kovomont a.s.</span>
                    <b>{{ t('ai.chat.total') }}</b>
                </div>
            </div>
        </figure>
    </PaperSlip>
</template>

<style scoped>
.chat {
    --slip-padding: 48px clamp(22px, 2.5vw, 36px) 36px;
    font-size: 16px;
}
figure {
    display: grid;
    gap: 18px;
    margin: 0;
}
figcaption {
    color: var(--g-muted);
    font-size: 14px;
}
.mine {
    justify-self: end;
    max-width: 88%;
    padding: 12px 18px;
    border-radius: 20px 20px 6px;
    background: var(--g-accent);
    color: #ffffff;
    font-weight: 500;
}
.reply { max-width: 94%; }
.reply b { font-weight: 700; }
.reply p { margin-top: 2px; }
.invoice {
    display: grid;
    gap: 8px;
    padding-top: 20px;
    border-top: 2px dashed var(--g-dash);
}
.invoice > div {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    justify-content: space-between;
    gap: 4px 12px;
}
.number {
    font-size: 20px;
    font-weight: 700;
    letter-spacing: -0.015em;
}
.tag {
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 14px;
}
.client { color: var(--g-muted); }
.invoice b {
    font-size: 30px;
    font-weight: 700;
    line-height: 1.2;
    letter-spacing: -0.03em;
}
@media (max-width: 640px) {
    .chat {
        --slip-over: 16px;
        --slip-padding: 38px min(22px, 5vw) 20px;
        width: auto;
    }
    .invoice b { font-size: 26px; }
}
</style>
