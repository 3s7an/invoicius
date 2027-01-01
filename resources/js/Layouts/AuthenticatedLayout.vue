<script setup lang="ts">
import { computed, onUnmounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppIcon, { type AppIconName } from '@/Components/AppIcon.vue';
import BrandMark from '@/Components/BrandMark.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import UserMenu from '@/Components/UserMenu.vue';
import { useChat } from '@/composables/useChat';

interface SharedProps extends Record<string, unknown> {
    flash: { success?: string; error?: string }
    chat_enabled: boolean
}

interface NavItem {
    label: string
    icon: AppIconName
    href: string
    active: boolean
}

const { t } = useI18n();
const page = usePage<SharedProps>();
const chat = useChat();

const navItems = computed<NavItem[]>(() => {
    // Read so the active link follows the address.
    void page.url;

    return [
        { label: t('nav.dashboard'), icon: 'dashboard', href: route('dashboard'), active: route().current('dashboard') },
        { label: t('nav.invoices'), icon: 'invoices', href: route('invoices'), active: route().current('invoices') || route().current('invoices.*') },
        { label: t('nav.recipients'), icon: 'recipients', href: route('recipients.index'), active: route().current('recipients.*') },
        { label: t('nav.automatizations'), icon: 'automatizations', href: route('automatizations.index'), active: route().current('automatizations.*') },
    ];
});

const flash = computed(() => page.props.flash ?? {});
const showFlash = ref(false);
let flashTimer: ReturnType<typeof setTimeout> | undefined;

watch(
    flash,
    ({ success, error }) => {
        clearTimeout(flashTimer);
        showFlash.value = Boolean(success || error);
        if (showFlash.value) {
            flashTimer = setTimeout(() => { showFlash.value = false; }, 4000);
        }
    },
    { immediate: true },
);

onUnmounted(() => clearTimeout(flashTimer));
</script>

<template>
    <div class="app-shell min-h-screen">
        <!-- ── Sidebar (desktop) ──────────────────────────────────────── -->
        <aside class="fixed bottom-[var(--sidebar-gap)] left-[var(--sidebar-gap)] top-[var(--sidebar-gap)] z-30 hidden w-[var(--sidebar-width)] flex-col rounded-block bg-sidebar md:flex">
            <Link :href="route('dashboard')" class="flex shrink-0 items-center gap-2.5 px-5 pb-4 pt-6 text-[19px] font-bold text-white">
                <BrandMark class="h-7 w-7 shrink-0" />
                Invoicius
            </Link>

            <nav class="flex flex-1 flex-col gap-1 overflow-y-auto px-3 py-1" :aria-label="t('nav.openMenu')">
                <Link
                    v-for="item in navItems"
                    :key="item.icon"
                    :href="item.href"
                    class="nav-link flex items-center gap-3 rounded-field px-3 py-[11px] text-[15px]"
                    :class="{ 'nav-link--active': item.active }"
                    :aria-current="item.active ? 'page' : undefined"
                >
                    <AppIcon :name="item.icon" tone="dark" class="h-[22px] w-[22px] shrink-0" />
                    {{ item.label }}
                </Link>
                <button
                    v-if="page.props.chat_enabled"
                    type="button"
                    class="nav-link flex items-center gap-3 rounded-field px-3 py-[11px] text-left text-[15px]"
                    aria-haspopup="dialog"
                    @click="chat.open"
                >
                    <AppIcon name="bob" tone="dark" class="h-[22px] w-[22px] shrink-0" />
                    {{ t('nav.bob') }}
                </button>
            </nav>

            <UserMenu class="m-3 shrink-0" />
        </aside>

        <!-- ── Top bar (mobile) ───────────────────────────────────────── -->
        <header class="fixed inset-x-0 top-0 z-30 flex h-14 items-center justify-between bg-sidebar pl-4 pr-2 md:hidden">
            <Link :href="route('dashboard')" class="flex items-center gap-2.5 text-lg font-bold text-white">
                <BrandMark class="h-7 w-7 shrink-0" />
                Invoicius
            </Link>
            <UserMenu compact />
        </header>

        <!-- ── Main ───────────────────────────────────────────────────── -->
        <main class="min-h-screen px-4 pb-28 pt-[76px] md:ml-[calc(var(--sidebar-width)+var(--sidebar-gap))] md:px-8 md:pb-12 md:pt-8">
            <slot />
        </main>

        <!-- ── Bottom menu (mobile) ───────────────────────────────────── -->
        <nav
            class="bottom-nav fixed inset-x-0 bottom-0 z-30 grid gap-1 bg-sidebar px-2 pt-1.5 md:hidden"
            :class="page.props.chat_enabled ? 'grid-cols-5' : 'grid-cols-4'"
            :aria-label="t('nav.openMenu')"
        >
            <Link
                v-for="item in navItems"
                :key="item.icon"
                :href="item.href"
                class="nav-link flex min-w-0 flex-col items-center gap-1 rounded-field px-0.5 py-1.5 text-xs"
                :class="{ 'nav-link--active': item.active }"
                :aria-current="item.active ? 'page' : undefined"
            >
                <AppIcon :name="item.icon" tone="dark" class="h-[22px] w-[22px] shrink-0" />
                <span class="max-w-full truncate">{{ item.label }}</span>
            </Link>
            <button
                v-if="page.props.chat_enabled"
                type="button"
                class="nav-link flex min-w-0 flex-col items-center gap-1 rounded-field px-0.5 py-1.5 text-xs"
                aria-haspopup="dialog"
                @click="chat.open"
            >
                <AppIcon name="bob" tone="dark" class="h-[22px] w-[22px] shrink-0" />
                <span class="max-w-full truncate">{{ t('nav.bob') }}</span>
            </button>
        </nav>

        <ConfirmDialog />

        <!-- ── Flash ──────────────────────────────────────────────────── -->
        <Transition
            enter-active-class="transition ease-out duration-300"
            enter-from-class="opacity-0 translate-y-2"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition ease-in duration-200"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 translate-y-2"
        >
            <div v-if="showFlash" class="pointer-events-none fixed inset-x-4 bottom-24 z-[60] flex justify-center md:bottom-6 md:left-[calc(var(--sidebar-width)+2*var(--sidebar-gap))]">
                <div
                    class="pointer-events-auto flex items-center gap-4 rounded-field px-4 py-3 text-sm font-semibold text-white shadow-lg"
                    :class="flash.error ? 'bg-danger' : 'bg-sidebar ring-1 ring-white/20'"
                    :role="flash.error ? 'alert' : 'status'"
                >
                    <span>{{ flash.error || flash.success }}</span>
                    <button type="button" class="text-lg leading-none opacity-70 hover:opacity-100" :aria-label="t('common.close')" @click="showFlash = false">&times;</button>
                </div>
            </div>
        </Transition>
    </div>
</template>

<style scoped>
.app-shell {
    background: var(--color-page);
    color: var(--color-gray-900);
    --brand-mark: var(--color-accent);
    --brand-letter: var(--color-sidebar);
}
.nav-link {
    color: var(--color-sidebar-text);
    font-weight: 500;
    transition: background-color 150ms ease;
}
.nav-link:hover { background: rgb(255 255 255 / 0.08); }
.nav-link--active,
.nav-link--active:hover {
    background: var(--color-sidebar-active);
    color: #fff;
    font-weight: 600;
}
.nav-link:focus-visible { outline: 2px solid #fff; outline-offset: 2px; }
.bottom-nav { padding-bottom: max(6px, env(safe-area-inset-bottom)); }
</style>
