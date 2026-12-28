<script setup lang="ts">
defineProps<{
    title: string
}>();
</script>

<template>
    <section class="card min-w-0 pb-2">
        <header class="flex items-center justify-between gap-3 px-5 pb-1.5 pt-4">
            <h2 class="text-lg font-bold text-gray-900">{{ title }}</h2>
            <slot name="actions" />
        </header>

        <slot />
    </section>
</template>
