<script setup lang="ts">
import HelperAvatar from '@/Components/HelperAvatar.vue';
import type { AutomatizationTypeValue } from '@/types';

defineProps<{
    title: string
    text?: string
    /** Helper that keeps the user company on an empty page. */
    helper?: AutomatizationTypeValue
}>();
</script>

<template>
    <div class="flex flex-col items-center px-5 py-12 text-center sm:py-16">
        <HelperAvatar v-if="helper" :type="helper" class="mb-4 h-20 w-20" />
        <h2 class="text-lg font-bold text-gray-900">{{ title }}</h2>
        <p v-if="text" class="mt-1 max-w-md text-[15px] text-gray-600">{{ text }}</p>
        <div v-if="$slots.default" class="mt-5">
            <slot />
        </div>
    </div>
</template>
