<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import BrandMark from '@/Components/BrandMark.vue';
</script>

<template>
    <Link :href="route('home')" class="brand">
        <BrandMark class="brand-mark" />
        Invoicius
    </Link>
</template>

<style scoped>
.brand {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    text-decoration: none;
    color: var(--g-ink);
    font: 700 19px/1 var(--g-font);
    letter-spacing: -0.015em;
}
.brand-mark {
    --brand-mark: var(--g-accent);
    width: 28px;
    height: 28px;
}
</style>
