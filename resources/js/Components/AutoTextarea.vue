<script setup lang="ts">
import { nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

/** One-line field that grows, so a long text can be read whole. Enter does not add a line. */
const model = defineModel<string>({ required: true });

defineProps<{ invalid?: boolean }>();

const field = ref<HTMLTextAreaElement | null>(null);
let observer: ResizeObserver | undefined;
let width = 0;

function fit(): void {
    const element = field.value;
    if (!element) return;

    element.style.height = 'auto';
    element.style.height = `${element.scrollHeight + element.offsetHeight - element.clientHeight}px`;
}

watch(model, () => nextTick(fit));

onMounted(() => {
    fit();
    observer = new ResizeObserver(([entry]) => {
        if (entry.contentRect.width === width) return;
        width = entry.contentRect.width;
        fit();
    });
    observer.observe(field.value!);
});
onUnmounted(() => observer?.disconnect());
</script>

<template>
    <textarea
        ref="field"
        v-model="model"
        rows="1"
        class="form-control resize-none overflow-hidden py-2.5 leading-snug"
        :aria-invalid="invalid || undefined"
        @keydown.enter.prevent
    />
</template>
