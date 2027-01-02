import { computed, reactive, readonly } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import { StreamResponseError, streamJsonEvents } from '@laravel/stream-vue';
import type { ChatAction, ChatCard, ChatEvent, ChatMessageView, ChatProblem, ChatState } from '@/types/chat';

interface State {
    open: boolean
    loading: boolean
    /** The panel knows what the server has; writing without that could start a second conversation. */
    loaded: boolean
    conversationId: string | null
    messages: ChatMessageView[]
    /** Changes waiting for a confirmation; always at the end of the conversation. */
    cards: ChatCard[]
    /** With more cards the server wants all the answers at once. */
    answers: Record<string, boolean>
    draft: string
    running: boolean
    /** An answer started elsewhere, or before the connection was lost. */
    waiting: boolean
    stopping: boolean
    /** Name of the tool Bob is using. */
    tool: string | null
    problem: ChatProblem | null
    blocked: 'credit_used' | 'unavailable' | null
    /** The last finished answer, for screen readers. */
    announcement: string
}

const EMPTY: Omit<State, 'open'> = {
    loading: false,
    loaded: false,
    conversationId: null,
    messages: [],
    cards: [],
    answers: {},
    draft: '',
    running: false,
    waiting: false,
    stopping: false,
    tool: null,
    problem: null,
    blocked: null,
    announcement: '',
};

const POLL_MS = 2500;
/** Longer than the server waits for the model and a tool together; after that the connection is dead. */
const SILENCE_MS = 90_000;
const REQUEST_TIMEOUT_MS = 20_000;

// Outside of the components, so the conversation goes on when the panel is closed or the page changes.
const state = reactive<State>({ open: false, ...structuredClone(EMPTY) });

let controller: AbortController | null = null;
let pollTimer: ReturnType<typeof setTimeout> | undefined;
let lastKey = 0;
/** Goes up when the user changes; answers that started before that are ignored. */
let session = 0;

/** A message sent before the connection was lost; only the finished answer shows whether the server has it. */
let unconfirmed: { text: string, index: number } | null = null;

const nextKey = (): string => `local-${++lastKey}`;

const busy = computed(() => state.running || state.waiting);

function lastAnswer(): ChatMessageView {
    const last = state.messages.at(-1);
    if (last?.role === 'assistant') return last;

    state.messages.push({ key: nextKey(), role: 'assistant', text: '', actions: [] });
    return state.messages.at(-1)!;
}

/** Brings the panel to what the server knows; used when opening it and after a lost connection. Says if it worked. */
async function load(): Promise<boolean> {
    const startedIn = session;
    clearTimeout(pollTimer);
    state.loading = state.messages.length === 0;

    try {
        const { data } = await axios.get<ChatState>(route('chat.show'), { timeout: REQUEST_TIMEOUT_MS });
        if (startedIn !== session || state.running) return true;

        state.loaded = true;
        if (state.problem === 'connection' || state.problem === 'signed_out') state.problem = null;
        state.waiting = data.busy;
        state.blocked = data.blocked === 'credit_used' || data.blocked === 'unavailable' ? data.blocked : null;

        // While an answer runs, the server does not have it yet and the panel may show more.
        if (!data.busy || state.messages.length === 0) {
            state.conversationId = data.conversationId;
            state.messages = data.messages.map(({ id, role, text, actions }) => ({ key: id, role, text, actions: [...actions] }));
            // An answer stays only if the card still shows the same.
            const shown = new Map(state.cards.map((card) => [card.id, card.version]));
            state.answers = Object.fromEntries(
                data.cards.filter((card) => card.id in state.answers && shown.get(card.id) === card.version).map((card) => [card.id, state.answers[card.id]]),
            );
            state.cards = [...data.cards];
        }
        if (!data.busy) returnUnconfirmed();
        if (data.busy) pollTimer = setTimeout(load, POLL_MS);
        return true;
    } catch (error) {
        if (startedIn !== session) return true;
        state.waiting = false;
        state.problem = problemAt(error);
        return false;
    } finally {
        if (startedIn === session) state.loading = false;
    }
}

function isSaved(text: string, index: number): boolean {
    return state.messages.some((item, position) => position >= index && item.role === 'user' && item.text === text);
}

/** The answer died on the server together with the message, so the user gets the text back. */
function returnUnconfirmed(): void {
    if (unconfirmed && !isSaved(unconfirmed.text, unconfirmed.index)) {
        if (!state.draft) state.draft = unconfirmed.text;
        if (!state.blocked) state.problem = 'failed';
    }
    unconfirmed = null;
}

/** For requests other than reading an answer. */
function problemAt(error: unknown): ChatProblem {
    const status = axios.isAxiosError(error) ? error.response?.status : undefined;
    if (status === 401 || status === 419) return 'signed_out';
    if (status === 404) return 'unavailable';
    return status === 409 ? 'busy' : 'connection';
}

function problemFrom(error: StreamResponseError): ChatProblem {
    const byStatus: Record<number, ChatProblem> = { 401: 'signed_out', 419: 'signed_out', 404: 'expired', 422: 'too_long', 429: 'too_fast' };
    if (byStatus[error.status]) return byStatus[error.status];

    try {
        return (JSON.parse(error.body) as { code?: ChatProblem }).code ?? 'failed';
    } catch {
        return 'failed';
    }
}

/** Reads one answer. Says whether the server kept what was sent; after a lost connection nobody knows. */
async function read(url: string, body: Record<string, unknown>): Promise<'saved' | 'refused' | 'stopped' | 'unknown'> {
    const startedIn = session;
    const abort = new AbortController();
    controller = abort;
    Object.assign(state, { running: true, stopping: false, tool: null, problem: null });

    let saved = true;
    let finished = false;
    let changed = false;
    /** A part of the text was not shown, because it came after stopping. */
    let skipped = false;
    // Texts before and after a step are separate paragraphs, the server joins them the same way.
    let newParagraph = true;

    // A dropped network or a sleeping laptop may never end the connection by itself.
    let silence: ReturnType<typeof setTimeout> | undefined;
    const waitForEvent = (): void => {
        clearTimeout(silence);
        silence = setTimeout(() => abort.abort(), SILENCE_MS);
    };
    waitForEvent();

    const onEvent = (event: ChatEvent): void => {
        if (startedIn !== session) return;
        waitForEvent();

        switch (event.type) {
            case 'text': {
                // The server has to finish and save the answer, but after stopping nobody wants to watch it.
                if (state.stopping) {
                    skipped = true;
                    break;
                }
                const answer = lastAnswer();
                answer.text += (newParagraph && answer.text ? '\n\n' : '') + event.delta;
                newParagraph = false;
                state.tool = null;
                break;
            }
            case 'tool':
                state.tool = event.tool;
                newParagraph = true;
                break;
            case 'approval':
                state.cards.push(event.card);
                break;
            case 'action':
                lastAnswer().actions.push(event.action);
                state.cards = state.cards.filter((card) => card.id !== event.action.id);
                changed ||= event.action.status !== 'cancelled' && event.action.tool !== 'get-invoice-pdf';
                break;
            case 'error':
                if (event.code === 'credit_used' || event.code === 'unavailable') state.blocked = event.code;
                else state.problem = event.code;
                break;
            case 'done':
                finished = true;
                saved = event.saved;
                state.conversationId = event.conversation_id;
        }
    };

    try {
        await streamJsonEvents<ChatEvent>({
            url,
            body,
            signal: abort.signal,
            // With only the type of a stream Laravel would answer an error with a page.
            headers: { Accept: 'application/json, text/event-stream' },
            onEvent,
        });
    } catch (error) {
        if (startedIn !== session) return 'unknown';

        if (error instanceof StreamResponseError) {
            finished = true;
            saved = false;
            // Only a message can be too long.
            const problem = error.status === 422 && !('message' in body) ? 'failed' : problemFrom(error);
            if (problem === 'credit_used' || problem === 'unavailable') state.blocked = problem;
            else state.problem = problem;
        }
    } finally {
        clearTimeout(silence);
    }

    if (startedIn !== session) return 'unknown';

    const stopped = state.stopping;
    Object.assign(state, { running: false, stopping: false, tool: null });
    controller = null;

    if (changed) router.reload();
    if (!finished) return 'unknown';
    if (saved) {
        if (skipped) await load();
        return 'saved';
    }
    return stopped ? 'stopped' : 'refused';
}

async function send(text: string): Promise<void> {
    const message = text.trim();
    if (!message || busy.value || !state.loaded || state.blocked) return;

    // Writing instead of answering means no.
    for (const card of state.cards) {
        lastAnswer().actions.push(cancelled(card));
    }
    const keep = state.messages.length;
    state.cards = [];
    state.answers = {};
    state.draft = '';
    state.messages.push(
        { key: nextKey(), role: 'user', text: message, actions: [] },
        { key: nextKey(), role: 'assistant', text: '', actions: [] },
    );

    const startedIn = session;
    const outcome = await read(route('chat.messages'), { conversation_id: state.conversationId, message });
    if (startedIn !== session) return;

    if (outcome === 'refused' || outcome === 'stopped') state.messages.splice(keep);
    if (outcome === 'stopped') {
        // Bob has not written anything yet, so the message is free to be changed.
        if (!state.draft) state.draft = message;
        // A card shown as cancelled is still waiting on the server.
        await load();
    } else if (outcome !== 'saved') {
        // The server finishes an answer even without us, so after a lost connection it may be there.
        const loaded = await load();
        if (startedIn !== session) return;

        const isThere = loaded && (state.waiting || isSaved(message, keep));
        if (outcome === 'unknown' && state.waiting) unconfirmed = { text: message, index: keep };
        if (outcome === 'refused' || !isThere) {
            if (!loaded) state.messages.splice(keep);
            if (!state.draft) state.draft = message;
            if (!state.blocked) state.problem ??= 'connection';
        }
    }
    announce();
}

function cancelled(card: ChatCard): ChatAction {
    return { id: card.id, tool: card.tool, status: 'cancelled', subject: null, links: [] };
}

async function answerCard(id: string, approved: boolean): Promise<void> {
    if (busy.value || id in state.answers) return;

    state.answers[id] = approved;
    if (state.cards.some((card) => !(card.id in state.answers))) return;

    const startedIn = session;
    const decisions = state.cards.map((card) => ({ id: card.id, approved: state.answers[card.id], version: card.version }));
    const handled = new Set(decisions.map((decision) => decision.id));
    const outcome = await read(route('chat.decisions', state.conversationId!), { decisions });
    if (startedIn !== session) return;

    if (outcome === 'saved') {
        state.cards = state.cards.filter((card) => !handled.has(card.id));
        state.answers = {};
    } else {
        state.answers = {};
        await load();
    }
    announce();
}

function announce(): void {
    const last = state.messages.at(-1);
    state.announcement = last?.role === 'assistant' ? last.text : '';
}

async function stop(): Promise<void> {
    if (!state.running || state.stopping) return;

    state.stopping = true;
    try {
        await axios.post(route('chat.stop'), undefined, { timeout: REQUEST_TIMEOUT_MS });
    } catch {
        state.stopping = false;
    }
}

async function startOver(): Promise<void> {
    if (busy.value) return;

    const startedIn = session;
    try {
        await axios.delete(route('chat.destroy'));
        if (startedIn !== session) return;
        const { blocked, draft } = state;
        Object.assign(state, structuredClone(EMPTY), { blocked, draft, loaded: true });
    } catch (error) {
        if (startedIn === session) state.problem = problemAt(error);
    }
}

function open(): void {
    state.open = true;
    if (!state.running) void load();
}

function close(): void {
    state.open = false;
}

/** For signing out or in, so nobody sees the conversation of someone else. */
function reset(): void {
    session++;
    clearTimeout(pollTimer);
    controller?.abort();
    controller = null;
    unconfirmed = null;
    Object.assign(state, { open: false }, structuredClone(EMPTY));
}

/** The conversation with Bob. The panel itself is ChatPanel, mounted above the pages in app.js. */
export function useChat() {
    return { state: readonly(state), busy, open, close, load, send, answerCard, stop, startOver, reset, setDraft: (text: string) => { state.draft = text; } };
}
