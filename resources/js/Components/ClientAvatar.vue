<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ name: string | null | undefined }>();

const initials = computed(() => {
    const name = (props.name ?? '').trim();
    const words = name.split(/[\s.,]+/).filter(Boolean);
    if (words.length >= 2) return (words[0][0] + words[1][0]).toUpperCase();
    return name.slice(0, 2).toUpperCase() || '–';
});
</script>

<template>
    <span
        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-field bg-gray-100 text-[13px] font-semibold text-gray-700"
        aria-hidden="true"
    >{{ initials }}</span>
</template>
