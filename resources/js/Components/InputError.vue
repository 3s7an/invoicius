<script setup>
defineProps({
    message: {
        type: String,
        default: '',
    },
});
</script>

<template>
    <p v-show="message" class="text-[13px] font-medium text-danger">{{ message }}</p>
</template>
