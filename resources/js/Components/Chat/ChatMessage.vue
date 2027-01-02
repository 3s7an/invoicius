<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import ChatText from '@/Components/Chat/ChatText';
import type { ChatAction, ChatMessageView } from '@/types/chat';

defineProps<{ message: ChatMessageView }>();

/** A link inside the app was followed, so the panel should get out of the way. */
const emit = defineEmits<{ leave: [] }>();

const { t, te } = useI18n();

const ICONS: Record<ChatAction['status'], string> = {
    done: 'pi-check-circle text-primary',
    cancelled: 'pi-ban text-gray-500',
    failed: 'pi-times-circle text-danger',
    started: 'pi-question-circle text-danger',
};

function actionLabel({ tool, status, subject }: ChatAction): string {
    if (status !== 'done') return t(`chat.action.${status}`);

    // Without a name the sentence would have a hole in it.
    return t(`chat.action.done.${subject && te(`chat.action.done.${tool}`) ? tool : 'other'}`, { subject });
}
</script>

<template>
    <div v-if="message.role === 'user'" class="flex justify-end">
        <p class="max-w-[85%] whitespace-pre-wrap rounded-card rounded-br-small bg-primary px-4 py-2.5 text-[15px] leading-relaxed text-white [overflow-wrap:anywhere]">
            <span class="sr-only">{{ t('chat.you') }}: </span>{{ message.text }}
        </p>
    </div>

    <div v-else-if="message.text || message.actions.length" class="space-y-2.5">
        <div v-if="message.text" class="text-[15px] leading-relaxed text-gray-900">
            <span class="sr-only">{{ t('chat.name') }}: </span>
            <ChatText :text="message.text" @leave="emit('leave')" />
        </div>

        <div v-for="action in message.actions" :key="action.id" class="rounded-field border border-line px-3.5 py-3">
            <p class="flex items-start gap-2.5 text-[15px] font-semibold text-gray-900">
                <i class="pi mt-1" :class="ICONS[action.status]" aria-hidden="true" />
                <span class="min-w-0 [overflow-wrap:anywhere]">{{ actionLabel(action) }}</span>
            </p>
            <div v-if="action.links.length" class="mt-2.5 flex flex-wrap gap-2">
                <template v-for="link in action.links" :key="link.url">
                    <a v-if="link.type === 'pdf'" :href="link.url" class="btn btn-sm btn-secondary">{{ t(`chat.action.links.${link.type}`) }}</a>
                    <Link v-else :href="link.url" class="btn btn-sm btn-secondary" @click="emit('leave')">{{ t(`chat.action.links.${link.type}`) }}</Link>
                </template>
            </div>
        </div>
    </div>
</template>
