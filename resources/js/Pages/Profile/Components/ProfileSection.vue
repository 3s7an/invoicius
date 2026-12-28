<script setup lang="ts">
defineProps<{
    title: string
    description: string
}>();
</script>

<template>
    <section class="grid card gap-x-10 gap-y-5 p-5 sm:p-7 lg:grid-cols-[minmax(220px,1fr)_minmax(0,2.6fr)]">
        <header>
            <h2 class="text-lg font-bold text-gray-900">{{ title }}</h2>
            <p class="mt-1 text-sm text-gray-600">{{ description }}</p>
        </header>

        <div class="min-w-0">
            <slot />
        </div>
    </section>
</template>
