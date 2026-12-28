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
    --brand-mark: var(--brand-color, var(--g-dark));
    display: inline-flex;
    align-items: center;
    gap: 10px;
    min-height: 44px;
    text-decoration: none;
    color: var(--brand-text, var(--g-dark));
    font: 700 21px/1 var(--g-font);
    letter-spacing: -0.02em;
}
.brand-mark {
    width: 30px;
    height: 30px;
}
</style>
