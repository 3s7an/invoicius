<script setup lang="ts">
/** Numbered cards torn from one strip of paper. A slot named after the key adds content under the text. */
defineProps<{
    steps: { key: string; title: string; text: string }[]
}>();
</script>

<template>
    <ol data-aos="fade-up">
        <li v-for="(step, index) in steps" :key="step.key">
            <span class="step-number" aria-hidden="true">{{ index + 1 }}</span>
            <div>
                <h3>{{ step.title }}</h3>
                <p>{{ step.text }}</p>
                <slot :name="step.key" />
            </div>
        </li>
    </ol>
</template>

<style scoped>
ol {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    margin: 64px 0 0;
    padding: 0;
    border-radius: 32px;
    background: #ffffff;
    list-style: none;
    overflow: hidden;
}
li {
    position: relative;
    padding: 36px 32px;
}
li + li { border-left: 2px dashed var(--g-dash); }
/* punched holes at both ends of the perforation */
li + li::before,
li + li::after {
    content: "";
    position: absolute;
    left: -15px;
    width: 28px;
    height: 28px;
    border-radius: 999px;
    background: var(--g-soft);
}
li + li::before { top: -14px; }
li + li::after { bottom: -14px; }
.step-number {
    display: block;
    margin-bottom: 56px;
    color: var(--g-accent);
    font-size: 96px;
    font-weight: 700;
    line-height: 1;
    letter-spacing: -0.05em;
}
h3 {
    font-size: 25px;
    font-weight: 700;
    line-height: 1.2;
    letter-spacing: -0.02em;
}
p {
    margin-top: 10px;
    color: var(--g-muted);
    font-size: 17px;
}
@media (max-width: 1160px) {
    li { padding: 32px 22px; }
}
@media (max-width: 960px) {
    ol { grid-template-columns: 1fr 1fr; }
    li:nth-child(3) { border-left: 0; }
    li:nth-child(n + 3) { border-top: 2px dashed var(--g-dash); }
    li::before,
    li::after { display: none; }
}
@media (max-width: 640px) {
    ol {
        grid-template-columns: 1fr;
        margin: 32px -8px 0;
        border-radius: 20px;
    }
    li {
        display: flex;
        gap: 16px;
        padding: 28px 22px;
    }
    li + li { border: 0; border-top: 2px dashed var(--g-dash); }
    li + li::before,
    li + li::after {
        display: block;
        top: -15px;
        bottom: auto;
    }
    li + li::before { left: -14px; }
    li + li::after {
        right: -14px;
        left: auto;
    }
    .step-number {
        flex-shrink: 0;
        width: 44px;
        margin: 0;
        font-size: 56px;
    }
    h3 { font-size: 21px; }
    p { font-size: 16px; }
}
</style>
