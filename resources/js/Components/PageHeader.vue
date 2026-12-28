<script setup lang="ts">
defineProps<{ title: string }>();
</script>

<template>
    <div class="mb-5 flex items-center justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-2xl font-bold leading-tight text-gray-900 sm:text-3xl">{{ title }}</h1>
            <p v-if="$slots.subtitle" class="mt-0.5 text-[15px] text-gray-600">
                <slot name="subtitle" />
            </p>
        </div>

        <div v-if="$slots.actions" class="flex shrink-0 flex-wrap items-center justify-end gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>
