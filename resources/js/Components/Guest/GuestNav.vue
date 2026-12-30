<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import GuestBrand from '@/Components/Guest/GuestBrand.vue';
import PaperSlip from '@/Components/Guest/PaperSlip.vue';
import LanguageSwitcher from '@/Components/LanguageSwitcher.vue';
import type { GuestPageProps } from '@/types/inertia';

const { t } = useI18n();
const page = usePage<GuestPageProps>();

const SECTIONS = ['features', 'automations', 'steps', 'faq'] as const;
const DESKTOP = '(min-width: 1001px)';

const signedIn = computed(() => page.props.auth.user !== null);

/** Sections are on the homepage; from other pages the link goes there first. */
const links = computed(() => {
    // A signed-in user is redirected from the homepage to the dashboard.
    if (signedIn.value) return [];

    const home = route().current('home') ? '' : route('home');

    return SECTIONS.map((id) => ({ id, href: `${home}#${id}` }));
});
const showAi = computed(() => page.props.mcp_enabled && !signedIn.value);
const aiCurrent = computed(() => (route().current('ai') ? 'page' : undefined));

const scrolled = ref(false);
const open = ref(false);
const toggle = ref<HTMLButtonElement | null>(null);
let desktop: MediaQueryList | undefined;

const onScroll = () => {
    scrolled.value = window.scrollY > 8;
};
const onDesktop = () => {
    open.value = false;
};

function closeWithKeyboard() {
    if (!open.value) return;
    open.value = false;
    toggle.value?.focus();
}

// The page behind the open menu stays where it is.
watch(open, (isOpen) => {
    document.documentElement.style.overflow = isOpen ? 'hidden' : '';
});

onMounted(() => {
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    desktop = window.matchMedia(DESKTOP);
    desktop.addEventListener('change', onDesktop);
});

onUnmounted(() => {
    window.removeEventListener('scroll', onScroll);
    desktop?.removeEventListener('change', onDesktop);
    document.documentElement.style.overflow = '';
});
</script>

<template>
    <header class="bar" :class="{ 'bar--scrolled': scrolled && !open }" @keydown.esc="closeWithKeyboard">
        <nav class="guest-wrap nav" :class="{ 'nav--signed-in': signedIn }" :aria-label="t('welcome.nav.label')">
            <GuestBrand class="nav-brand" />

            <div class="nav-links">
                <a v-for="link in links" :key="link.id" :href="link.href">
                    {{ t(`welcome.nav.${link.id}`) }}
                </a>
                <Link v-if="showAi" :href="route('ai')" :aria-current="aiCurrent">
                    {{ t('welcome.nav.ai') }}
                </Link>
            </div>

            <div class="nav-right">
                <LanguageSwitcher :class="{ wide: !signedIn }" />
                <template v-if="!signedIn">
                    <Link :href="route('login')" class="nav-login wide">
                        {{ t('welcome.nav.login') }}
                    </Link>
                    <Link :href="route('register')" class="g-pill g-pill--dark g-pill--sm nav-register">
                        {{ t('welcome.nav.register') }}
                    </Link>
                </template>
                <Link v-else :href="route('dashboard')" class="g-pill g-pill--dark g-pill--sm nav-register">
                    {{ t('welcome.nav.backToApp') }}
                </Link>
                <button
                    v-if="!signedIn"
                    ref="toggle"
                    type="button"
                    class="nav-toggle"
                    :class="{ 'nav-toggle--open': open }"
                    :aria-expanded="open"
                    aria-controls="guest-menu"
                    :aria-label="t(open ? 'welcome.nav.closeMenu' : 'welcome.nav.openMenu')"
                    @click="open = !open"
                >
                    <i class="pi" :class="open ? 'pi-times' : 'pi-bars'" aria-hidden="true" />
                </button>
            </div>

            <div v-if="!signedIn" v-show="open" id="guest-menu" class="menu">
                <PaperSlip class="menu-slip">
                    <ul>
                        <li v-for="link in links" :key="link.id">
                            <a :href="link.href" @click="open = false">
                                {{ t(`welcome.nav.${link.id}`) }}
                                <i class="pi pi-arrow-right" aria-hidden="true" />
                            </a>
                        </li>
                        <li v-if="showAi">
                            <Link :href="route('ai')" :aria-current="aiCurrent" @click="open = false">
                                {{ t('welcome.nav.ai') }}
                                <i class="pi pi-arrow-right" aria-hidden="true" />
                            </Link>
                        </li>
                    </ul>
                    <Link :href="route('login')" class="g-pill g-pill--line g-pill--block">
                        {{ t('welcome.nav.login') }}
                    </Link>
                    <LanguageSwitcher class="menu-lang" />
                </PaperSlip>
            </div>
        </nav>
    </header>
</template>

<style scoped>
.bar {
    position: sticky;
    top: 0;
    z-index: 50;
    background: var(--g-green);
    color: var(--g-dark);
    transition: box-shadow 0.2s ease;
}
.bar--scrolled { box-shadow: 0 14px 30px -14px rgb(5 46 34 / 0.45); }
.nav {
    display: grid;
    grid-template-columns: 1fr auto 1fr;
    align-items: center;
    gap: 12px;
    height: var(--g-nav-height);
}
.nav-links { display: flex; }
.nav-links a,
.nav-login {
    display: inline-flex;
    align-items: center;
    height: 44px;
    padding: 0 14px;
    font-weight: 500;
    text-decoration: none;
    white-space: nowrap;
}
.nav-login {
    padding: 0 10px;
    font-weight: 600;
}
.nav-links a:hover,
.nav-links a[aria-current],
.nav-login:hover {
    text-decoration: underline;
    text-decoration-thickness: 2px;
    text-underline-offset: 6px;
}
.nav-right {
    --g-tray: var(--g-green-soft);
    --g-muted: var(--g-dark);
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 12px;
}
.bar {
    --lang-font: 600 14px/1 var(--font-sans);
    --lang-padding: 12px 11px;
}
.nav-toggle {
    display: none;
    flex-shrink: 0;
    width: 44px;
    height: 44px;
    place-items: center;
    border: 0;
    border-radius: 999px;
    background: var(--g-green-soft);
    color: var(--g-dark);
    font-size: 18px;
    cursor: pointer;
}
.nav-toggle--open {
    background: var(--g-dark);
    color: var(--g-green);
}

/* menu on small screens */
.menu {
    position: absolute;
    inset: 100% 0 auto;
    height: calc(100dvh - var(--g-nav-height));
    padding: 8px 12px 32px;
    background: var(--g-green);
    overflow-y: auto;
}
.menu-slip {
    --slip-over: 16px;
    --slip-padding: 22px 22px 14px;
    max-width: 480px;
    margin-inline: auto;
}
.menu ul {
    margin: 0 0 20px;
    padding: 0;
    list-style: none;
}
.menu li { border-bottom: 2px dashed var(--g-dash); }
.menu li a {
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-height: 60px;
    font-size: 22px;
    font-weight: 600;
    letter-spacing: -0.015em;
    text-decoration: none;
}
.menu li a[aria-current] { color: var(--g-accent); }
.menu li i {
    color: var(--g-accent);
    font-size: 16px;
}
.menu-lang {
    display: flex;
    width: max-content;
    margin: 14px auto 0;
}

@media (min-width: 1001px) {
    .menu { display: none; }
}
@media (max-width: 1000px) {
    .nav { grid-template-columns: 1fr auto; }
    .nav-links,
    .wide { display: none; }
    .nav-toggle { display: grid; }
    .nav-right { gap: 8px; }
}
@media (max-width: 420px) {
    .nav { padding-inline: clamp(14px, 5.1vw, 20px); }
    .nav-register { padding-inline: 14px; }
}
/* only the logo mark, so that everything fits */
@media (max-width: 440px) {
    .nav--signed-in .nav-brand {
        gap: 0;
        font-size: 0;
    }
}
@media (max-width: 360px) {
    .nav .nav-brand {
        gap: 0;
        font-size: 0;
    }
}
</style>
