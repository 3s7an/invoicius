<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import CopyButton from '@/Components/Guest/CopyButton.vue';
import StepCards from '@/Components/Guest/StepCards.vue';
import { CLAUDE_CONNECTORS_URL } from '../Utils/claude';

const props = defineProps<{
    url: string
}>();

const { t } = useI18n();

const STEPS = ['copy', 'add', 'signIn', 'allow'] as const;

const steps = computed(() => STEPS.map((key) => ({
    key,
    title: t(`ai.guide.steps.${key}.title`),
    text: t(`ai.guide.steps.${key}.text`),
})));

const command = computed(() => `claude mcp add --transport http invoicius ${props.url}`);
</script>

<template>
    <section id="guide" class="guide" aria-labelledby="guide-title">
        <div class="guest-wrap g-section">
            <div class="g-head" data-head>
                <h2 id="guide-title" class="g-h2" data-reveal="lines">{{ t('ai.guide.title') }}</h2>
                <p class="g-lead" data-head-lead>{{ t('ai.guide.description') }}</p>
            </div>

            <div class="address" data-aos="fade-up">
                <div>
                    <p>{{ t('ai.guide.address') }}</p>
                    <code>{{ url }}</code>
                </div>
                <CopyButton :text="url" :subject="t('ai.guide.address')" />
            </div>

            <StepCards :steps="steps" class="guide-steps">
                <template #add>
                    <a :href="CLAUDE_CONNECTORS_URL" target="_blank" rel="noopener" class="step-link">
                        <span>{{ t('ai.guide.openClaude') }}</span>
                        <i class="pi pi-external-link" aria-hidden="true" />
                    </a>
                </template>
            </StepCards>

            <details class="terminal">
                <summary>
                    {{ t('ai.guide.terminal.title') }}
                    <i class="pi pi-plus" aria-hidden="true" />
                    <i class="pi pi-minus" aria-hidden="true" />
                </summary>
                <p>{{ t('ai.guide.terminal.text') }}</p>
                <div class="command">
                    <code>{{ command }}</code>
                    <CopyButton :text="command" :subject="t('ai.guide.terminal.command')" />
                </div>
            </details>
        </div>
    </section>
</template>

<style scoped>
.guide {
    background: var(--g-soft);
    scroll-margin-top: -120px; /* past the receipt that hangs over the edge, and its shadow */
}
.guide > .g-section { padding-top: calc(var(--g-space) + 56px); }
.address {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px 32px;
    margin-top: 64px;
    padding: 28px 32px;
    border-radius: 32px;
    background: #ffffff;
}
.address p {
    color: var(--g-muted);
    font-size: 15px;
}
.address code {
    display: block;
    margin-top: 2px;
    font: 700 clamp(20px, 2.5vw, 34px)/1.25 var(--g-font);
    letter-spacing: -0.02em;
    overflow-wrap: anywhere;
}
.guide-steps { margin-top: 16px; }
.step-link {
    display: inline-block;
    margin-top: 6px;
    padding-block: 9px;
    color: var(--g-accent);
    font-weight: 600;
    text-decoration: none;
}
.step-link span {
    text-decoration: underline;
    text-underline-offset: 3px;
}
.step-link i {
    margin-left: 4px;
    font-size: 13px;
}
.step-link:hover { color: var(--g-accent-hover); }
.terminal { margin-top: 28px; }
summary {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    min-height: 44px;
    font-size: 17px;
    font-weight: 600;
    list-style: none;
    cursor: pointer;
}
summary::-webkit-details-marker { display: none; }
summary:hover { color: var(--g-accent); }
summary i { font-size: 14px; }
details[open] .pi-plus,
details:not([open]) .pi-minus { display: none; }
.terminal p {
    max-width: 720px;
    color: var(--g-muted);
}
.command {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px 24px;
    margin-top: 14px;
    padding: 16px 16px 16px 24px;
    border-radius: 20px;
    background: #ffffff;
}
.command code {
    min-width: 0;
    font: 500 15px/1.6 ui-monospace, SFMono-Regular, Menlo, monospace;
    overflow-wrap: anywhere;
}
/* in line with the step cards below */
@media (max-width: 1160px) {
    .address { padding-inline: 22px; }
}
@media (max-width: 640px) {
    .address,
    .command {
        flex-direction: column;
        align-items: stretch;
        padding: 22px;
        border-radius: 20px;
    }
    .address { margin: 32px -8px 0; }
    .guide-steps { margin-top: 10px; }
    .command { margin-inline: -8px; }
}
</style>
