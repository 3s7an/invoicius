<script setup lang="ts">
import { nextTick, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const model = defineModel<string>({ required: true });

const props = defineProps<{
    /** Bob is answering: the button stops him. Writing ahead is still possible. */
    running: boolean
    stopping: boolean
    disabled: boolean
}>();

const emit = defineEmits<{ send: []; stop: [] }>();

const { t } = useI18n();
const field = ref<HTMLTextAreaElement | null>(null);

/** On a touch screen Enter has to add a line, there is no Shift to hold. */
const isTouch = window.matchMedia('(pointer: coarse)').matches;

function fit(): void {
    const element = field.value;
    if (!element) return;

    element.style.height = 'auto';
    element.style.height = `${element.scrollHeight + element.offsetHeight - element.clientHeight}px`;
}

function onEnter(event: KeyboardEvent): void {
    if (event.shiftKey || event.isComposing || isTouch) return;

    event.preventDefault();
    send();
}

function send(): void {
    if (model.value.trim() && !props.running && !props.disabled) emit('send');
}

/** The button for stopping appears under the mouse, so the second click of a double click would land on it. */
const DOUBLE_CLICK_MS = 500;
let startedAt = 0;

function stop(): void {
    if (performance.now() - startedAt > DOUBLE_CLICK_MS) emit('stop');
}

/** Opening a keyboard over the conversation is not welcome, so only with a mouse. */
function focus(): void {
    if (!isTouch) field.value?.focus();
}

watch(model, () => nextTick(fit));
watch(() => props.running, (running) => { if (running) startedAt = performance.now(); }, { flush: 'sync' });
onMounted(fit);
defineExpose({ focus });
</script>

<template>
    <form class="flex items-end gap-2" @submit.prevent="send">
        <textarea
            ref="field"
            v-model="model"
            rows="1"
            maxlength="2000"
            class="form-control max-h-40 flex-1 resize-none py-2.5 leading-snug"
            :placeholder="t('chat.placeholder')"
            :aria-label="t('chat.placeholder')"
            :enterkeyhint="isTouch ? 'enter' : 'send'"
            @keydown.enter="onEnter"
        />
        <button v-if="running" type="button" class="btn btn-secondary w-11 shrink-0 !px-0" :disabled="stopping" :aria-label="t('chat.stop')" @click="stop">
            <i class="pi pi-stop-circle text-lg" aria-hidden="true" />
        </button>
        <button v-else type="submit" class="btn btn-primary w-11 shrink-0 !px-0" :disabled="disabled || !model.trim()" :aria-label="t('chat.send')">
            <i class="pi pi-send" aria-hidden="true" />
        </button>
    </form>
</template>
