<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import GuestBrand from '@/Components/Guest/GuestBrand.vue';
import type { GuestPageProps } from '@/types/inertia';

const { t } = useI18n();
const page = usePage<GuestPageProps>();

const signedIn = computed(() => page.props.auth.user !== null);
/** On the homepage a bare `#id`, so that the link scrolls smoothly. */
const home = computed(() => (route().current('home') ? '' : route('home')));

const SECTIONS = ['automations', 'features', 'faq'] as const;
const year = new Date().getFullYear();
</script>

<template>
    <footer class="footer">
        <div class="guest-wrap">
            <div class="foot">
                <div>
                    <GuestBrand />
                    <p>{{ t('welcome.footer.tagline') }}</p>
                </div>
                <div>
                    <h3>{{ t('welcome.footer.product') }}</h3>
                    <ul>
                        <!-- A signed-in user is redirected from the homepage to the dashboard. -->
                        <template v-if="!signedIn">
                            <li v-for="id in SECTIONS" :key="id">
                                <a :href="`${home}#${id}`">{{ t(`welcome.nav.${id}`) }}</a>
                            </li>
                        </template>
                        <li v-if="page.props.mcp_enabled"><Link :href="route('ai')">{{ t('welcome.footer.ai') }}</Link></li>
                    </ul>
                </div>
                <div>
                    <h3>{{ t('welcome.footer.account') }}</h3>
                    <ul v-if="signedIn">
                        <li><Link :href="route('dashboard')">{{ t('welcome.footer.dashboard') }}</Link></li>
                        <li><Link :href="route('profile.edit')">{{ t('welcome.footer.profile') }}</Link></li>
                    </ul>
                    <ul v-else>
                        <li><Link :href="route('login')">{{ t('welcome.nav.login') }}</Link></li>
                        <li><Link :href="route('register')">{{ t('welcome.footer.register') }}</Link></li>
                        <li><Link :href="route('password.request')">{{ t('welcome.footer.forgotPassword') }}</Link></li>
                    </ul>
                </div>
            </div>

            <div class="legal">
                <span>Invoicius · {{ year }}</span>
                <span>invoicius.online</span>
                <span>Developed by <a href="https://www.tristanprekop.com" target="_blank" rel="noopener">tristanprekop.com</a></span>
            </div>
        </div>
    </footer>
</template>

<style scoped>
.footer {
    --brand-color: var(--g-green);
    --brand-letter: var(--g-dark);
    --brand-text: #ffffff;
    --g-focus: var(--g-green);
    padding-block: 176px 24px; /* the paper of the block above hangs into the footer */
    background: var(--g-dark);
    color: var(--g-on-dark);
}
.foot {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 260px 260px;
    gap: 48px;
}
.foot p {
    max-width: 400px;
    margin-top: 10px;
}
.foot h3 {
    margin-bottom: 6px;
    font-size: 15px;
    font-weight: 500;
}
.foot ul {
    margin: 0;
    padding: 0;
    list-style: none;
}
.foot li a {
    display: inline-flex;
    align-items: center;
    min-height: 44px;
    color: #ffffff;
    text-decoration: none;
}
.foot li a:hover { color: var(--g-green); }
.legal {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 2px 16px;
    margin-top: 56px;
    padding-top: 14px;
    border-top: 2px dashed #3f7362;
    font-size: 15px;
}
.legal a {
    display: inline-flex;
    align-items: center;
    min-height: 44px;
    color: #ffffff;
    font-weight: 600;
    text-decoration: underline;
    text-underline-offset: 3px;
}
.legal a:hover { color: var(--g-green); }

@media (max-width: 960px) {
    .foot {
        grid-template-columns: minmax(0, 1fr) 150px 150px;
        gap: 24px;
    }
}
@media (max-width: 640px) {
    .footer { padding-block: 140px 20px; }
    .foot { grid-template-columns: 1fr 1fr; }
    .foot > div:first-child { grid-column: 1 / -1; }
    .legal {
        margin-top: 32px;
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>
