import { onUnmounted, ref } from 'vue';

const FEEDBACK_MS = 2000;

/** Copies a text and says for a moment how it went. */
export function useCopy() {
    const status = ref<'idle' | 'copied' | 'failed'>('idle');
    let timer: number | undefined;

    const copy = async (text: string): Promise<void> => {
        try {
            await navigator.clipboard.writeText(text);
            status.value = 'copied';
        } catch {
            // The browser refused, or the page is not on HTTPS.
            status.value = 'failed';
        }

        window.clearTimeout(timer);
        timer = window.setTimeout(() => { status.value = 'idle'; }, FEEDBACK_MS);
    };

    onUnmounted(() => window.clearTimeout(timer));

    return { status, copy };
}
