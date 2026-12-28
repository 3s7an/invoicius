<script setup>
import { inject, onMounted, ref } from 'vue';
import { FORM_FIELD } from '@/utils/formField';

const model = defineModel({
    type: [String, Number, null],
    required: true,
});

const props = defineProps({
    invalid: {
        type: Boolean,
        default: false,
    },
});

const field = inject(FORM_FIELD, null);
const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        v-model="model"
        ref="input"
        class="form-control"
        :aria-invalid="props.invalid || field?.invalid || undefined"
        :aria-describedby="field?.invalid ? field.errorId : undefined"
    >
</template>
