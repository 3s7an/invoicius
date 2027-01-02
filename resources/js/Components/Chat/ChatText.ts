import { h, type FunctionalComponent, type VNodeChild } from 'vue';
import { Link } from '@inertiajs/vue3';

const INLINE = /\*\*(.+?)\*\*|`([^`]+)`|\[([^\]]+)\]\(([^)\s]+)\)|(https?:\/\/[^\s)]+)/g;
const BULLET = /^\s*[-*•]\s+/;
const NUMBER = /^\s*\d+[.)]\s+/;

/** Links only to this app: the text comes from a model and can repeat what somebody wrote into an invoice. */
function link(label: string, href: string, leave: () => void): VNodeChild {
    let url: URL;
    try {
        url = new URL(href, window.location.origin);
    } catch {
        return label;
    }

    if (url.origin !== window.location.origin) return label === href ? label : `${label} (${href})`;

    const props = { href: url.href, class: 'font-semibold text-primary underline underline-offset-4' };
    return url.pathname.endsWith('/pdf') ? h('a', props, label) : h(Link, { ...props, onClick: leave }, () => label);
}

function inline(text: string, leave: () => void): VNodeChild[] {
    const parts: VNodeChild[] = [];
    let end = 0;

    for (const match of text.matchAll(INLINE)) {
        parts.push(text.slice(end, match.index));
        const [whole, bold, code, label, href, address] = match;
        if (bold) parts.push(h('strong', { class: 'font-semibold' }, bold));
        else if (code) parts.push(code);
        else if (label) parts.push(link(label, href, leave));
        else parts.push(link(address, address, leave));
        end = match.index + whole.length;
    }

    return [...parts, text.slice(end)];
}

/** The few kinds of formatting Bob uses. It builds elements, never HTML from his text. */
const ChatText: FunctionalComponent<{ text: string }, { leave: [] }> = ({ text }, { emit }) => {
    const leave = (): void => emit('leave');
    const blocks: VNodeChild[] = [];
    let lines: string[] = [];
    let kind: 'p' | 'ul' | 'ol' = 'p';

    const flush = (): void => {
        if (!lines.length) return;
        blocks.push(kind === 'p'
            ? h('p', lines.flatMap((line, index) => (index ? [h('br'), ...inline(line, leave)] : inline(line, leave))))
            : h(kind, { class: kind === 'ul' ? 'list-disc space-y-1 pl-5' : 'list-decimal space-y-1 pl-5' }, lines.map((line) => h('li', inline(line, leave)))));
        lines = [];
    };

    for (const line of text.split('\n')) {
        const next = BULLET.test(line) ? 'ul' : NUMBER.test(line) ? 'ol' : 'p';
        if (!line.trim()) {
            // A blank line between two items does not end the list.
            if (kind === 'p') flush();
            continue;
        }
        if (next !== kind) flush();
        kind = next;
        lines.push(line.replace(next === 'ul' ? BULLET : next === 'ol' ? NUMBER : /^#+\s+/, ''));
    }
    flush();

    return h('div', { class: 'space-y-2 [overflow-wrap:anywhere]' }, blocks);
};
ChatText.props = ['text'];
ChatText.emits = ['leave'];

export default ChatText;
