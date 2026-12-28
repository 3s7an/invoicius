<script setup>
defineProps({
    value: {
        type: String,
        default: '',
    },
});
</script>

<template>
    <label class="block text-[13px] font-semibold text-gray-900">
        <template v-if="value">{{ value }}</template>
        <slot v-else />
    </label>
</template>
