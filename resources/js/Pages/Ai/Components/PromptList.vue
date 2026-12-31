<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import CopyButton from '@/Components/Guest/CopyButton.vue';

const { t } = useI18n();

/** Every example needs a tool on the MCP server (app/Mcp/Tools). */
const PROMPTS = ['client', 'invoice', 'overdue', 'total', 'status', 'pdf'] as const;
</script>

<template>
    <section class="prompts" aria-labelledby="prompts-title">
        <div class="guest-wrap g-section">
            <div class="g-head" data-head>
                <h2 id="prompts-title" class="g-h2" data-reveal="lines">{{ t('ai.prompts.title') }}</h2>
                <p class="g-lead" data-head-lead>{{ t('ai.prompts.description') }}</p>
            </div>

            <ul data-stagger>
                <li v-for="key in PROMPTS" :key="key" data-stagger-item>
                    <p class="prompt">{{ t(`ai.prompts.items.${key}.text`) }}</p>
                    <div class="foot">
                        <p>{{ t(`ai.prompts.items.${key}.note`) }}</p>
                        <CopyButton :text="t(`ai.prompts.items.${key}.text`)" :subject="t(`ai.prompts.items.${key}.text`)" />
                    </div>
                </li>
            </ul>
        </div>
    </section>
</template>

<style scoped>
.prompts { background: var(--color-primary-tint); }
.prompts .g-lead { color: var(--color-gray-700); }
ul {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
    margin: 64px 0 0;
    padding: 0;
    list-style: none;
}
/* the shape of a chat message */
li {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 28px;
    padding: 32px;
    border-radius: 32px 32px 8px;
    background: #ffffff;
}
.prompt {
    font-size: 25px;
    font-weight: 700;
    line-height: 1.25;
    letter-spacing: -0.02em;
}
.foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px 24px;
}
.foot p { color: var(--g-muted); }
.foot button { margin-top: auto; } /* level in one row, whatever the length of the note */
@media (max-width: 960px) {
    ul { grid-template-columns: minmax(0, 1fr); }
}
@media (max-width: 640px) {
    ul {
        gap: 10px;
        margin: 32px -8px 0;
    }
    li {
        gap: 18px;
        padding: 24px 22px;
        border-radius: 20px 20px 6px;
    }
    .prompt { font-size: 20px; }
    .foot {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>
