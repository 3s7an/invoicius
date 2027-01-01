<script setup lang="ts">
import { computed, defineAsyncComponent, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useChat } from '@/composables/useChat';
import type { AuthUser } from '@/types/inertia';

/** In a file of its own, so the first page does not wait for it; the browser fetches it later in the background. */
const ChatPanel = defineAsyncComponent(() => import('@/Components/Chat/ChatPanel.vue'));

const page = usePage<{ auth?: { user: AuthUser | null }; chat_enabled?: boolean }>();
const { state, reset } = useChat();

const userId = computed(() => (page.props?.chat_enabled ? page.props.auth?.user?.id : undefined) ?? null);
const used = ref(false);

watch(userId, () => {
    used.value = false;
    reset();
});
watch(() => state.open, (open) => { used.value ||= open; });
</script>

<template>
    <ChatPanel v-if="used && userId !== null" />
</template>
