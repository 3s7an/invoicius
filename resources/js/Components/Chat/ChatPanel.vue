<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import bobAvatar from '@/assets/helpers/bob.svg';
import AppDrawer from '@/Components/AppDrawer.vue';
import ApprovalCard from '@/Components/Chat/ApprovalCard.vue';
import ChatInput from '@/Components/Chat/ChatInput.vue';
import ChatMessage from '@/Components/Chat/ChatMessage.vue';
import { useChat } from '@/composables/useChat';
import type { ChatCard, ChatMessageView } from '@/types/chat';

const EXAMPLES = ['invoice', 'unpaid', 'client', 'stats'] as const;

const { t, te } = useI18n();
const { state, busy, close, load, send, answerCard, stop, startOver, setDraft } = useChat();

const messages = computed(() => state.messages as ChatMessageView[]);
const cards = computed(() => state.cards as ChatCard[]);
const isEmpty = computed(() => state.loaded && !state.messages.length && !busy.value);
const draft = computed({ get: () => state.draft, set: setDraft });

const status = computed(() => {
    if (state.loading) return t('chat.loading');
    if (state.stopping) return t('chat.stopping');
    if (state.waiting) return t('chat.waiting');
    if (!state.running) return '';
    if (state.tool) return t(`chat.working.${te(`chat.working.${state.tool}`) ? state.tool : 'thinking'}`);
    // The growing text is a sign of work by itself.
    return state.messages.at(-1)?.text && !state.cards.length && !state.messages.at(-1)?.actions.length ? '' : t('chat.working.thinking');
});

const problem = computed(() => {
    if (state.blocked === 'unavailable') return t('chat.problem.unavailable');
    return state.problem ? t(`chat.problem.${state.problem}`) : '';
});

const end = ref<HTMLElement | null>(null);
const input = ref<InstanceType<typeof ChatInput> | null>(null);

/** Follows the answer, unless the user has scrolled up to read something. */
let follow = true;
const scroller = (): HTMLElement | null => end.value?.closest<HTMLElement>('.overflow-y-auto') ?? null;

function onScroll(): void {
    const element = scroller();
    if (element) follow = element.scrollHeight - element.scrollTop - element.clientHeight < 80;
}

function toEnd(): void {
    const element = scroller();
    // The introduction is read from its start.
    if (element && follow) element.scrollTop = isEmpty.value ? 0 : element.scrollHeight;
}

watch(
    () => [state.messages.length, state.messages.at(-1)?.text, state.messages.at(-1)?.actions.length, state.cards.length, status.value, problem.value],
    () => nextTick(toEnd),
);

watch(
    () => state.open,
    async (open) => {
        if (!open) return;
        follow = true;
        await nextTick();
        // The drawer takes the focus first.
        await nextTick();
        scroller()?.addEventListener('scroll', onScroll, { passive: true });
        toEnd();
        input.value?.focus();
    },
    { immediate: true },
);

/** The pressed button is gone, and with it the focus. */
async function answer(id: string, approved: boolean): Promise<void> {
    void answerCard(id, approved);
    await nextTick();
    const next = scroller()?.querySelector<HTMLElement>('[data-confirm]:not(:disabled)');
    if (next) {
        next.focus();
        return;
    }
    focusInput();
}

/** On a touch screen the field does not take the focus, so at least it stays in the panel. */
function focusInput(): void {
    input.value?.focus();
    if (document.activeElement === document.body) scroller()?.closest<HTMLElement>('[role="dialog"]')?.focus({ preventScroll: true });
}

async function submit(text: string): Promise<void> {
    follow = true;
    void send(text);
    await nextTick();
    focusInput();
}

/** iOS puts the keyboard over the page instead of making the page smaller. */
function fitKeyboard(): void {
    const viewport = window.visualViewport;
    if (!viewport) return;

    const covered = state.open && viewport.scale === 1 ? Math.max(0, window.innerHeight - viewport.height - viewport.offsetTop) : 0;
    document.documentElement.style.setProperty('--keyboard-height', `${Math.round(covered)}px`);
    void nextTick(toEnd);
}

onMounted(() => window.visualViewport?.addEventListener('resize', fitKeyboard));
onUnmounted(() => {
    window.visualViewport?.removeEventListener('resize', fitKeyboard);
    document.documentElement.style.removeProperty('--keyboard-height');
});
</script>

<template>
    <AppDrawer :show="state.open" :title="t('chat.name')" narrow @close="close">
        <template #icon>
            <img :src="bobAvatar" alt="" class="h-9 w-9 shrink-0 rounded-full">
        </template>
        <template #actions>
            <button v-if="state.messages.length" type="button" class="btn btn-sm btn-secondary" :disabled="busy" @click="startOver">
                {{ t('chat.newConversation') }}
            </button>
        </template>

        <div class="flex min-h-full flex-col pt-4">
            <div v-if="isEmpty" class="my-auto flex flex-col items-center py-6 text-center">
                <img :src="bobAvatar" alt="" class="h-24 w-24 rounded-full">
                <p class="mt-5 max-w-sm text-lg font-semibold leading-snug text-gray-900">{{ t('chat.intro') }}</p>
                <p class="mt-2 max-w-sm text-[15px] text-gray-600">{{ t('chat.introNote') }}</p>
                <template v-if="!state.blocked">
                    <p class="mt-7 text-sm text-gray-600">{{ t('chat.examplesLabel') }}</p>
                    <ul class="mt-2.5 w-full max-w-sm space-y-2">
                        <li v-for="example in EXAMPLES" :key="example">
                            <button
                                type="button"
                                class="w-full rounded-field border border-gray-300 px-4 py-3 text-left text-[15px] font-medium text-gray-900 transition-colors hover:border-gray-400 hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                @click="submit(t(`chat.examples.${example}`))"
                            >
                                {{ t(`chat.examples.${example}`) }}
                            </button>
                        </li>
                    </ul>
                </template>
            </div>

            <div v-else class="space-y-5">
                <ChatMessage v-for="message in messages" :key="message.key" :message="message" @leave="close" />
                <ApprovalCard
                    v-for="card in cards"
                    :key="card.id"
                    :card="card"
                    :answer="state.answers[card.id]"
                    :disabled="busy"
                    :sending="state.running"
                    @answer="(approved) => answer(card.id, approved)"
                />
            </div>

            <p v-if="status" class="mt-5 flex items-center gap-2.5 text-[15px] text-gray-600" role="status">
                <i class="pi pi-spin pi-spinner" aria-hidden="true" />
                {{ status }}
            </p>
            <p v-if="problem" class="mt-5 rounded-field bg-danger-soft px-3.5 py-3 text-[15px] text-danger-hover" role="alert">{{ problem }}</p>
            <button v-if="!state.loaded && !state.loading && state.problem === 'connection'" type="button" class="btn btn-secondary mt-3 self-start" @click="load">
                {{ t('chat.retry') }}
            </button>
            <div ref="end" />
            <p class="sr-only" aria-live="polite">{{ state.announcement }}</p>
        </div>

        <template #footer>
            <div v-if="state.blocked === 'credit_used'" class="rounded-field bg-primary-soft px-4 py-3.5">
                <p class="font-semibold text-gray-900">{{ t('chat.creditUsed.title') }}</p>
                <p class="mt-1 text-[15px] text-gray-700">{{ t('chat.creditUsed.text') }}</p>
            </div>
            <template v-else>
                <ChatInput
                    ref="input"
                    v-model="draft"
                    :running="state.running"
                    :stopping="state.stopping"
                    :disabled="busy || !state.loaded || state.blocked !== null"
                    @send="submit(draft)"
                    @stop="stop"
                />
                <p class="mt-2 text-xs leading-snug text-gray-600">{{ t('chat.note') }}</p>
            </template>
        </template>
    </AppDrawer>
</template>
