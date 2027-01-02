<script setup lang="ts">
import { nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import CloseButton from '@/Components/CloseButton.vue';

const props = defineProps<{
    show: boolean
    title: string
    badge?: string
    subtitle?: string
    /** For content that reads badly in long lines, such as a conversation. */
    narrow?: boolean
}>();

const emit = defineEmits<{ close: [] }>();

function close() {
    emit('close');
}

function handleEscape(e: KeyboardEvent) {
    // A list, a calendar or a dialog opened over the drawer closes first.
    if (e.key === 'Escape' && props.show && !e.defaultPrevented && !document.querySelector('dialog[open]')) {
        e.preventDefault();
        e.stopImmediatePropagation();
        close();
    }
}

const panel = ref<HTMLElement | null>(null);
let opener: HTMLElement | null = null;

/** While the drawer is open, the page behind it cannot be scrolled, clicked or reached with the keyboard. */
function lockPage(locked: boolean) {
    document.body.style.overflow = locked ? 'hidden' : '';
    document.getElementById('app')?.toggleAttribute('inert', locked);
}

watch(
    () => props.show,
    async (show, wasShown) => {
        if (show) {
            opener = document.activeElement as HTMLElement | null;
            await nextTick();
            lockPage(true);
            panel.value?.focus({ preventScroll: true });
        } else if (wasShown) {
            lockPage(false);
            opener?.focus({ preventScroll: true });
        }
    },
    { immediate: true },
);

onMounted(() => document.addEventListener('keydown', handleEscape));
onUnmounted(() => {
    document.removeEventListener('keydown', handleEscape);
    if (props.show) lockPage(false);
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="duration-300 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="show"
                class="fixed inset-0 z-40 bg-gray-950/60"
                @click="close"
            />
        </Transition>

        <Transition
            enter-active-class="duration-300 ease-out"
            enter-from-class="translate-x-full"
            enter-to-class="translate-x-0"
            leave-active-class="duration-200 ease-in"
            leave-from-class="translate-x-0"
            leave-to-class="translate-x-full"
        >
            <div
                v-if="show"
                ref="panel"
                tabindex="-1"
                role="dialog"
                aria-modal="true"
                :aria-label="title"
                class="fixed right-0 top-0 z-50 flex w-full transform flex-col bg-white focus:outline-none sm:rounded-l-block"
                :class="narrow ? 'sm:max-w-[520px]' : 'sm:max-w-[860px]'"
                style="bottom: var(--keyboard-height, 0px); box-shadow: -4px 0 24px rgba(0,0,0,.12);"
            >
                <div class="flex shrink-0 items-center gap-3 border-b border-gray-200 px-4 py-4 sm:px-7">
                    <div class="flex min-w-0 flex-1 items-center gap-2.5">
                        <slot name="icon" />
                        <h2 class="text-xl font-bold text-gray-900">{{ title }}</h2>
                        <span v-if="badge" class="text-sm text-gray-500">{{ badge }}</span>
                    </div>
                    <slot name="actions" />
                    <CloseButton @click="close" />
                </div>

                <div class="flex-1 overflow-y-auto px-4 pb-7 sm:px-7 pt-1">
                    <slot />
                </div>

                <div v-if="$slots.footer" class="shrink-0 border-t border-gray-200 px-4 py-3.5 sm:px-7">
                    <slot name="footer" />
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
