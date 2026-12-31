<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';

/**
 * A sheet of paper hanging from a dark slot, torn off at the bottom.
 * Once in view, the slot appears and the paper is printed out of it.
 */
const props = defineProps<{
    /** Printing time in ms. Without it, a longer paper prints longer. */
    duration?: number
}>();

const MS_PER_PIXEL = 2.8;
const MIN_DURATION = 1000;
const MAX_DURATION = 2400;
const VIEW_OFFSET = 120;

const slip = ref<HTMLElement | null>(null);
const printing = ref(false);
const printTime = ref(`${MIN_DURATION}ms`);
let observer: IntersectionObserver | undefined;

onMounted(() => {
    const element = slip.value;

    if (!element) return;

    observer = new IntersectionObserver((entries) => {
        if (!entries.some((entry) => entry.isIntersecting)) return;

        const byHeight = Math.min(MAX_DURATION, Math.max(MIN_DURATION, element.offsetHeight * MS_PER_PIXEL));

        printTime.value = `${Math.round(props.duration ?? byHeight)}ms`;
        printing.value = true;
        observer?.disconnect();
    }, { rootMargin: `0px 0px -${VIEW_OFFSET}px` });

    observer.observe(element);
});

onUnmounted(() => observer?.disconnect());
</script>

<template>
    <div ref="slip" class="slip" :class="{ 'slip--printing': printing }" :style="{ '--print-time': printTime }">
        <div class="slot" aria-hidden="true" />
        <div class="feed">
            <div class="paper">
                <div class="sheet">
                    <slot />
                </div>
                <div class="teeth" aria-hidden="true" />
            </div>
        </div>
    </div>
</template>

<style scoped>
.slip {
    --over: var(--slip-over, 20px); /* how far the slot reaches past the paper */
    --slot-time: min(300ms, var(--print-time) / 5);
    position: relative;
    width: 100%;
}
.slot {
    position: absolute;
    inset: 0 0 auto;
    height: 20px;
    border-radius: 999px;
    background: var(--g-dark);
    animation: slot-in var(--slot-time) cubic-bezier(0.16, 1, 0.3, 1) both paused;
}
/* Cuts the paper only at the slot; the shadow stays whole on the other sides. */
.feed {
    position: relative;
    top: 10px;
    margin: 0 var(--over) 10px;
    clip-path: inset(0 -100px -100px);
    animation: feed-in 1ms var(--slot-time) both paused;
}
.paper {
    animation: paper-out var(--print-time) cubic-bezier(0.25, 0.5, 0.35, 1) var(--slot-time) both paused;
    filter: drop-shadow(0 24px 32px rgb(5 46 34 / 0.28));
}
.sheet {
    padding: var(--slip-padding, 44px 22px 14px);
    background: #ffffff;
    color: var(--g-ink);
}
/* The shadow of the slot stays in place while the paper moves under it. */
.feed::after {
    content: "";
    position: absolute;
    inset: 0 0 auto;
    height: 18px;
    background: linear-gradient(rgb(5 46 34 / 0.28), rgb(5 46 34 / 0));
    pointer-events: none;
}
.teeth {
    height: 18px;
    margin-top: -1px;
    background: conic-gradient(from -45deg at 50% 100%, #ffffff 90deg, transparent 90.5deg) 0 0 / 36px 18px round no-repeat;
    clip-path: inset(0 0 1px); /* the last row of the gradient shows as a thin line */
}

.slip--printing > .slot,
.slip--printing > .feed,
.slip--printing > .feed > .paper { animation-play-state: running; }

@keyframes slot-in {
    from { opacity: 0; transform: scaleX(0); }
}
@keyframes feed-in {
    from { opacity: 0; }
}
@keyframes paper-out {
    from { transform: translateY(-100%); }
}
@media print {
    .slot,
    .feed,
    .paper { animation: none; }
}
</style>
