<script setup lang="ts">
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const model = defineModel<string>({ required: true });

defineProps<{ placeholder: string }>();

const input = ref<HTMLInputElement | null>(null);

function clear(): void {
    model.value = '';
    input.value?.focus();
}
</script>

<template>
    <div class="relative w-full sm:max-w-sm">
        <i class="pi pi-search pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-gray-500" aria-hidden="true" />
        <input
            ref="input"
            v-model="model"
            type="text"
            role="searchbox"
            :placeholder="placeholder"
            :aria-label="placeholder"
            class="form-control pl-10 pr-10"
            @keydown.esc="clear"
        >
        <button
            v-if="model"
            type="button"
            class="absolute right-1.5 top-1/2 inline-flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-small text-gray-500 hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
            :aria-label="t('common.clearSearch')"
            @click="clear"
        >
            <i class="pi pi-times text-xs" aria-hidden="true" />
        </button>
    </div>
</template>
