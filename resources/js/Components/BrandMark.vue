<script setup lang="ts">
/** The receipt with the letter I. The colours follow `--brand-mark` and `--brand-letter`. */
</script>

<template>
    <svg viewBox="0 0 96 96" xmlns="http://www.w3.org/2000/svg" fill="none" aria-hidden="true">
        <path
            d="M26 6h44a8 8 0 0 1 8 8v76l-10-8-10 8-10-8-10 8-10-8-10 8V14a8 8 0 0 1 8-8z"
            fill="var(--brand-mark, var(--color-primary))"
        />
        <path
            d="M36 24h24M48 24v34M36 58h24"
            stroke="var(--brand-letter, #fff)"
            stroke-width="10"
            stroke-linecap="round"
        />
    </svg>
</template>
