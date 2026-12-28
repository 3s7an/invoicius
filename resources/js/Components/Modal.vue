<script>
/** Open dialogs, the last one is on top and is the only one that reacts to Escape. */
const openDialogs = [];
</script>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, onUnmounted, ref, watch } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    maxWidth: {
        type: String,
        default: '2xl',
    },
    closeable: {
        type: Boolean,
        default: true,
    },
    /** Name of the dialog for screen readers. */
    label: {
        type: String,
        default: undefined,
    },
});

const emit = defineEmits(['close', 'closed']);
const dialog = ref();
const showSlot = ref(props.show);
// A drawer under the modal may already lock the page, so the previous value is put back.
let previousOverflow = '';

function openDialog() {
    previousOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    showSlot.value = true;
    dialog.value?.showModal();
    openDialogs.push(dialog.value);
    // The content is rendered only now, too late for the browser's own autofocus.
    nextTick(() => dialog.value?.querySelector('[autofocus]')?.focus());
}

function leaveStack() {
    const index = openDialogs.indexOf(dialog.value);
    if (index !== -1) openDialogs.splice(index, 1);
}

function closeDialog() {
    leaveStack();
    document.body.style.overflow = previousOverflow;
    setTimeout(() => {
        dialog.value?.close();
        showSlot.value = false;
        emit('closed');
    }, 200);
}

watch(
    () => props.show,
    (show) => {
        if (show) {
            openDialog();
        } else {
            closeDialog();
        }
    },
);

const close = () => {
    if (props.closeable) {
        emit('close');
    }
};

const closeOnEscape = (e) => {
    // An open list or calendar inside the dialog has already used the key.
    if (e.key !== 'Escape' || e.defaultPrevented || openDialogs.at(-1) !== dialog.value) return;

    e.preventDefault();
    e.stopImmediatePropagation();
    close();
};

onMounted(() => {
    document.addEventListener('keydown', closeOnEscape);
    if (props.show) {
        openDialog();
    }
});

onBeforeUnmount(() => {
    leaveStack();
    // Returns the focus to where it was before.
    dialog.value?.close();
});

onUnmounted(() => {
    document.removeEventListener('keydown', closeOnEscape);

    if (props.show) document.body.style.overflow = previousOverflow;
});

const maxWidthClass = computed(() => {
    return {
        sm: 'sm:max-w-sm',
        md: 'sm:max-w-md',
        lg: 'sm:max-w-lg',
        xl: 'sm:max-w-xl',
        '2xl': 'sm:max-w-2xl',
        '4xl': 'sm:max-w-4xl',
    }[props.maxWidth];
});
</script>

<template>
    <dialog
        class="z-50 m-0 min-h-full min-w-full overflow-y-auto bg-transparent backdrop:bg-transparent"
        ref="dialog"
        @cancel.prevent
        :aria-label="label"
    >
        <div
            class="fixed inset-0 z-50 flex overflow-y-auto px-4 py-6 sm:px-6"
            scroll-region
        >
            <Transition
                enter-active-class="ease-out duration-300"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="ease-in duration-200"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-show="show"
                    class="fixed inset-0 transform transition-all"
                    @click="close"
                >
                    <div
                        class="absolute inset-0 bg-gray-950/60"
                    />
                </div>
            </Transition>

            <Transition
                enter-active-class="ease-out duration-300"
                enter-from-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                enter-to-class="opacity-100 translate-y-0 sm:scale-100"
                leave-active-class="ease-in duration-200"
                leave-from-class="opacity-100 translate-y-0 sm:scale-100"
                leave-to-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            >
                <div
                    v-show="show"
                    class="m-auto w-full transform overflow-hidden rounded-card bg-white shadow-xl transition-all"
                    :class="maxWidthClass"
                >
                    <slot v-if="showSlot" />
                </div>
            </Transition>
        </div>
    </dialog>
</template>
