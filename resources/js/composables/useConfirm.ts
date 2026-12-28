import { reactive, readonly } from 'vue';
import { i18n } from '@/i18n';

export interface ConfirmOptions {
    title: string
    message: string
    confirmLabel: string
    /** Default: "Cancel". */
    cancelLabel?: string
    /** Name of a PrimeIcons icon. */
    icon?: string
}

const state = reactive<ConfirmOptions & { show: boolean }>({
    show: false,
    title: '',
    message: '',
    confirmLabel: '',
    cancelLabel: undefined,
    icon: undefined,
});

let lastAnswer = false;
let resolveAnswer: ((confirmed: boolean) => void) | null = null;

/** Asks before something is lost. The dialog itself is ConfirmDialog in the layout. */
export function useConfirm() {
    function confirm(options: ConfirmOptions): Promise<boolean> {
        resolveAnswer?.(false);
        Object.assign(state, { cancelLabel: undefined, icon: undefined }, options, { show: true });

        return new Promise((resolve) => { resolveAnswer = resolve; });
    }

    function answer(confirmed: boolean): void {
        state.show = false;
        lastAnswer = confirmed;
    }

    /** Called when the dialog is gone, so what follows can move the focus on the page. */
    function settle(): void {
        resolveAnswer?.(lastAnswer);
        resolveAnswer = null;
    }

    /** For closing a form: asks only when there is something to lose. */
    async function confirmDiscard(isDirty: boolean): Promise<boolean> {
        const { t } = i18n.global;

        return !isDirty || confirm({
            title: t('common.discard.title'),
            message: t('common.discard.message'),
            confirmLabel: t('common.discard.confirm'),
            cancelLabel: t('common.discard.cancel'),
            icon: 'exclamation-triangle',
        });
    }

    return { state: readonly(state), confirm, confirmDiscard, answer, settle };
}
