<script setup lang="ts">
import { computed, ref } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps<{
    app_name: string
    app_host: string
    email: string
    auth_token: string
    csrf_token: string
}>();

const submitting = ref(false);

const destination = computed(() =>
    ['localhost', '127.0.0.1', '[::1]'].includes(props.app_host)
        ? t('auth.connectApp.thisComputer', { host: props.app_host })
        : props.app_host,
);
</script>

<template>
    <GuestLayout
        :card-title="t('auth.connectApp.title')"
        :title="t('auth.connectApp.title')"
        :lead="t('auth.connectApp.lead')"
    >
        <Head :title="t('auth.connectApp.title')" />

        <h3 class="wants">{{ t('auth.connectApp.wants', { app: app_name }) }}</h3>

        <dl class="facts">
            <div>
                <dt>{{ t('auth.connectApp.returnsTo') }}</dt>
                <dd>{{ destination }}</dd>
            </div>
            <div>
                <dt>{{ t('auth.connectApp.account') }}</dt>
                <dd>{{ email }}</dd>
            </div>
        </dl>

        <p>{{ t('auth.connectApp.allows') }}</p>
        <ul class="allows">
            <li>{{ t('auth.connectApp.can.read') }}</li>
            <li>{{ t('auth.connectApp.can.write') }}</li>
        </ul>
        <p class="hint">{{ t('auth.connectApp.password') }}</p>

        <!-- Plain forms: the answer leads to the website of the app, where Inertia cannot follow. -->
        <div class="actions">
            <form method="post" :action="route('passport.authorizations.deny')" @submit="submitting = true">
                <input type="hidden" name="_token" :value="csrf_token">
                <input type="hidden" name="_method" value="DELETE">
                <input type="hidden" name="auth_token" :value="auth_token">
                <button type="submit" class="g-pill g-pill--line g-pill--block" :disabled="submitting">
                    {{ t('auth.connectApp.deny') }}
                </button>
            </form>
            <form method="post" :action="route('passport.authorizations.approve')" @submit="submitting = true">
                <input type="hidden" name="_token" :value="csrf_token">
                <input type="hidden" name="auth_token" :value="auth_token">
                <button type="submit" class="g-pill g-pill--block" :disabled="submitting">
                    {{ t('auth.connectApp.allow') }}
                </button>
            </form>
        </div>
    </GuestLayout>
</template>

<style scoped>
.wants {
    font-size: 20px;
    font-weight: 700;
    line-height: 1.3;
    overflow-wrap: anywhere;
}
.facts {
    display: grid;
    gap: 12px;
    margin: 18px 0;
}
.facts dt { color: var(--g-muted); font-size: 14.5px; }
.facts dd { font-weight: 600; overflow-wrap: anywhere; }
.allows {
    margin: 6px 0 12px;
    padding-left: 20px;
    list-style: disc;
}
.hint { color: var(--g-muted); font-size: 14.5px; }
.actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin: 24px 0 16px;
}
</style>
