<script setup lang="ts">
defineProps<{
    checked: boolean
    label: string
}>();

const emit = defineEmits<{ toggle: [] }>();
</script>

<template>
    <button
        type="button"
        role="switch"
        :aria-checked="checked"
        :aria-label="label"
        class="relative h-7 w-[46px] shrink-0 rounded-full transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
        :class="checked ? 'bg-primary' : 'bg-gray-400'"
        @click="emit('toggle')"
    >
        <span
            class="absolute left-[3px] top-[3px] h-[22px] w-[22px] rounded-full bg-white transition-transform duration-150"
            :class="checked ? 'translate-x-[18px]' : ''"
        />
    </button>
</template>
