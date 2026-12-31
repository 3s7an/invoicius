<script setup lang="ts">
/** The green opening block: text on the left, a sheet of paper from the default slot on the right. */
defineProps<{
    eyebrow: string
    title: string
    subtitle: string
    note?: string
}>();
</script>

<template>
    <section class="hero" aria-labelledby="hero-title">
        <div class="pattern" aria-hidden="true">
            <div class="rings rings--light" />
            <div class="rings rings--dark" />
        </div>

        <div class="guest-wrap hero-grid">
            <div class="hero-text">
                <p class="eyebrow" data-intro>{{ eyebrow }}</p>
                <h1 id="hero-title" data-reveal="lines" data-reveal-instant>{{ title }}</h1>
                <p class="subtitle" data-intro>{{ subtitle }}</p>
                <div class="actions" data-intro>
                    <slot name="actions" />
                </div>
                <p v-if="note" class="note" data-intro>{{ note }}</p>
            </div>

            <slot />
        </div>
    </section>
</template>

<style scoped>
.hero {
    --paper-width: clamp(384px, 32.23vw, 464px);
    position: relative;
    z-index: 1;
    background: var(--g-green);
    /* Continues the green up behind the see-through navigation. */
    box-shadow: 0 calc(-1 * var(--g-nav-height)) 0 var(--g-green);
    color: var(--g-dark);
}
/* A banknote rosette with its middle behind the paper. It fades out before the text. */
.pattern {
    --size: min(1400px, 130vw - 472px);
    --paper-middle: calc(max(0px, (100vw - var(--g-max)) / 2) + var(--g-pad) + var(--paper-width) / 2);
    position: absolute;
    inset: calc(-1 * var(--g-nav-height)) 0 0;
    z-index: -1;
    overflow: hidden;
    mask-image: linear-gradient(to left, #000 calc(var(--paper-middle) + var(--size) * 0.17), transparent calc(var(--paper-middle) + var(--size) * 0.42));
    pointer-events: none;
}
/* The light rings turn to the left, the dark one between them to the right. */
.rings {
    position: absolute;
    top: calc(50% - var(--size) / 2);
    right: calc(var(--paper-middle) - var(--size) / 2);
    width: var(--size);
    height: var(--size);
    background: center / contain no-repeat;
    animation: rings-turn 120s linear infinite;
}
.rings--light {
    background-image: url("../../../images/guest/rosette-light.svg");
    animation-direction: reverse;
}
.rings--dark { background-image: url("../../../images/guest/rosette-dark.svg"); }
@keyframes rings-turn {
    to { transform: rotate(1turn); }
}
.hero-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) var(--paper-width);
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

@media (max-width: 960px) {
    /* The paper is under the text here, so the pattern grows from the bottom. */
    .pattern {
        --size: 1080px;
        mask-image: linear-gradient(to top, #000 calc(var(--pattern-lift, 0px) + 240px), transparent calc(var(--pattern-lift, 0px) + 390px));
    }
    .rings {
        top: auto;
        right: calc(50% - var(--size) / 2);
        bottom: calc(var(--pattern-lift, 0px) - 420px);
    }
    .hero-grid {
        grid-template-columns: minmax(0, 1fr);
        padding-top: 32px;
    }
    h1 { font-size: min(112px, 11.7vw); }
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
}
</style>
