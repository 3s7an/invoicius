<script setup lang="ts">
/** A sheet of paper hanging from a dark slot, torn off at the bottom. */
</script>

<template>
    <div class="slip">
        <div class="slot" aria-hidden="true" />
        <div class="paper">
            <div class="sheet">
                <slot />
            </div>
            <div class="teeth" aria-hidden="true" />
        </div>
    </div>
</template>

<style scoped>
.slip {
    --over: var(--slip-over, 20px); /* how far the slot reaches past the paper */
    position: relative;
    width: 100%;
}
.slot {
    position: absolute;
    inset: 0 0 auto;
    height: 20px;
    border-radius: 999px;
    background: var(--g-dark);
}
.paper {
    position: relative;
    top: 10px;
    margin: 0 var(--over) 10px;
    filter: drop-shadow(0 24px 32px rgb(5 46 34 / 0.28));
}
.sheet {
    position: relative;
    padding: var(--slip-padding, 44px 22px 14px);
    background: #ffffff;
    color: var(--g-ink);
}
.sheet::before {
    content: "";
    position: absolute;
    inset: 0 0 auto;
    height: 18px;
    background: linear-gradient(rgb(5 46 34 / 0.28), rgb(5 46 34 / 0));
}
.teeth {
    height: 18px;
    margin-top: -1px;
    background: conic-gradient(from -45deg at 50% 100%, #ffffff 90deg, transparent 90.5deg) 0 0 / 36px 18px round no-repeat;
}
</style>
