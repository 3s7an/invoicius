<script setup lang="ts">
import { computed, onMounted, onUnmounted } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import type { AuthUser } from '@/types/inertia';

/** Says what will be missing on the invoice until the user fills in their own details. */
const { t } = useI18n();
const page = usePage<{ auth: { user: AuthUser } }>();

const missing = computed(() => {
    const { ico, street, city, iban } = page.props.auth.user;

    return [
        !ico && t('invoices.missingBilling.ico'),
        !(street && city) && t('invoices.missingBilling.address'),
        !iban && 'IBAN',
    ].filter(Boolean).join(', ');
});

// The profile opens in a new tab, so the unfinished invoice stays here; the notice goes away on return.
function refresh(): void {
    if (missing.value) router.reload({ only: ['auth'] });
}

onMounted(() => window.addEventListener('focus', refresh));
onUnmounted(() => window.removeEventListener('focus', refresh));
</script>

<template>
    <div v-if="missing" class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-field bg-[var(--status-awaiting-soft)] px-4 py-3 text-[15px] text-[var(--status-awaiting-text)]" role="status">
        <p class="min-w-0 flex-1 basis-64">
            <strong class="font-bold">{{ t('invoices.missingBilling.title') }}</strong>
            {{ t('invoices.missingBilling.text', { fields: missing }) }}
        </p>
        <a
            :href="route('profile.edit')"
            target="_blank"
            class="rounded-check font-semibold underline underline-offset-4 focus:outline-none focus-visible:ring-2 focus-visible:ring-current"
        >{{ t('invoices.missingBilling.link') }}</a>
    </div>
</template>
