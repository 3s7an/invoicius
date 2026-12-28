<script setup lang="ts">
import { computed, provide, reactive } from 'vue';
import { useI18n } from 'vue-i18n';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { FORM_FIELD } from '@/utils/formField';

const { t } = useI18n();

const props = defineProps<{
    /** Id of the input inside. */
    id: string
    label: string
    error?: string
    hint?: string
    optional?: boolean
    /** Name of a PrimeIcons icon shown inside the input. */
    icon?: string
}>();

const errorId = computed(() => `${props.id}-error`);

// The input marks itself as invalid for screen readers; the red border comes from .form-field--invalid.
provide(FORM_FIELD, reactive({ invalid: computed(() => !!props.error), errorId }));
</script>

<template>
    <div class="form-field" :class="{ 'form-field--invalid': error, 'form-field--icon': icon }">
        <InputLabel :for="id">
            {{ label }}
            <span v-if="optional" class="font-normal text-gray-500">({{ t('common.optional') }})</span>
        </InputLabel>
        <div class="relative mt-1.5">
            <i v-if="icon" :class="`pi pi-${icon}`" class="pointer-events-none absolute left-3.5 top-1/2 z-10 -translate-y-1/2 text-sm text-gray-500" aria-hidden="true" />
            <slot />
        </div>
        <InputError :id="errorId" class="mt-1.5" :message="error" />
        <p v-if="hint && !error" class="mt-1.5 text-[13px] text-gray-500">{{ hint }}</p>
    </div>
</template>
