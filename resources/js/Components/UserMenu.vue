<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import LanguageSwitcher from '@/Components/LanguageSwitcher.vue';
import type { AuthUser } from '@/types/inertia';

defineProps<{
    /** Only the round avatar, for the mobile header. */
    compact?: boolean
}>();

const { t } = useI18n();
const page = usePage<{ auth: { user: AuthUser } }>();
const user = computed(() => page.props.auth.user);

const initials = computed(() =>
    user.value.name.split(/\s+/).slice(0, 2).map((word: string) => word[0]).join('').toUpperCase(),
);

const open = ref(false);
const root = ref<HTMLElement | null>(null);

function onDocClick(event: MouseEvent) {
    if (root.value && !root.value.contains(event.target as Node)) {
        open.value = false;
    }
}

function onEscape(event: KeyboardEvent) {
    if (event.key === 'Escape') open.value = false;
}

onMounted(() => {
    document.addEventListener('click', onDocClick);
    document.addEventListener('keydown', onEscape);
});
onUnmounted(() => {
    document.removeEventListener('click', onDocClick);
    document.removeEventListener('keydown', onEscape);
});

watch(() => page.url, () => { open.value = false; });
</script>

<template>
    <div ref="root" class="relative">
        <Transition
            enter-active-class="transition ease-out duration-100"
            enter-from-class="opacity-0 scale-95"
            enter-to-class="opacity-100 scale-100"
            leave-active-class="transition ease-in duration-75"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 scale-95"
        >
            <div
                v-if="open"
                class="absolute right-0 z-40 rounded-field border border-gray-200 bg-white p-1.5 shadow-lg"
                :class="compact ? 'top-[calc(100%+8px)] w-56' : 'bottom-[calc(100%+6px)] left-0'"
            >
                <Link
                    :href="route('profile.edit')"
                    class="flex w-full items-center gap-2.5 rounded-small px-2.5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-100"
                >
                    <i class="pi pi-user text-[13px]" aria-hidden="true" />
                    {{ t('nav.profile') }}
                </Link>
                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="flex w-full items-center gap-2.5 rounded-small px-2.5 py-2.5 text-sm font-medium text-danger hover:bg-danger-soft"
                >
                    <i class="pi pi-sign-out text-[13px]" aria-hidden="true" />
                    {{ t('nav.logout') }}
                </Link>
                <div class="my-1 h-px bg-gray-200" />
                <div class="flex items-center justify-between gap-2 py-1 pl-2.5 pr-1 text-sm font-medium text-gray-700">
                    {{ t('nav.language') }}
                    <LanguageSwitcher />
                </div>
            </div>
        </Transition>

        <button
            type="button"
            class="flex items-center gap-2.5 rounded-field text-left text-white transition-colors duration-150 hover:bg-white/10"
            :class="[compact ? 'p-1.5' : 'w-full px-2.5 py-2', open ? 'bg-white/10' : '']"
            :aria-label="compact ? t('nav.account') : undefined"
            :aria-expanded="open"
            @click="open = !open"
        >
            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-accent text-xs font-bold text-accent-contrast">
                {{ initials }}
            </span>
            <template v-if="!compact">
                <span class="min-w-0 flex-1 truncate text-sm font-semibold">{{ user.name }}</span>
                <i
                    class="pi pi-chevron-up shrink-0 text-[10px] text-sidebar-text transition-transform duration-150"
                    :class="open ? 'rotate-180' : ''"
                    aria-hidden="true"
                />
            </template>
        </button>
    </div>
</template>
