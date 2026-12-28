<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import HelperAvatar from '@/Components/HelperAvatar.vue';
import type { DashboardFirstSteps } from '../Utils/types';

const { t } = useI18n();

const props = defineProps<{ done: DashboardFirstSteps }>();

const steps = computed(() => [
    { key: 'billing', done: props.done.billing, href: route('profile.edit') },
    { key: 'client', done: props.done.client, href: route('recipients.create', { from_first_steps: 1 }) },
    { key: 'invoice', done: false, href: route('invoices', { new: 1 }) },
]);

/** The first unfinished step gets the main button. */
const next = computed(() => steps.value.find((step) => !step.done)?.key);
</script>

<template>
    <section class="card p-5 sm:p-7">
        <div class="flex items-center gap-4">
            <HelperAvatar type="invoice_auto_gen" class="h-16 w-16 sm:h-20 sm:w-20" />
            <div class="min-w-0">
                <h2 class="text-xl font-bold text-gray-900 sm:text-2xl">{{ t('dashboard.firstSteps.title') }}</h2>
                <p class="mt-1 text-[15px] text-gray-600">{{ t('dashboard.firstSteps.text') }}</p>
            </div>
        </div>

        <ol class="mt-6 divide-y divide-gray-200 border-t border-gray-200">
            <li v-for="(step, index) in steps" :key="step.key" class="flex flex-wrap items-center gap-x-4 gap-y-3 py-4 last:pb-0">
                <span
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-[15px] font-bold"
                    :class="step.done ? 'bg-primary text-white' : 'bg-primary-tint text-primary-hover'"
                >
                    <i v-if="step.done" class="pi pi-check text-sm" :aria-label="t('dashboard.firstSteps.done')" role="img" />
                    <template v-else>{{ index + 1 }}</template>
                </span>
                <div class="min-w-0 flex-1 basis-48">
                    <p class="text-base font-bold text-gray-900">{{ t(`dashboard.firstSteps.${step.key}.title`) }}</p>
                    <p class="text-sm text-gray-600">{{ t(`dashboard.firstSteps.${step.key}.text`) }}</p>
                </div>
                <Link v-if="!step.done" :href="step.href" class="btn ml-[52px] sm:ml-0" :class="step.key === next ? 'btn-primary' : 'btn-secondary'">
                    {{ t(`dashboard.firstSteps.${step.key}.button`) }}
                </Link>
            </li>
        </ol>
    </section>
</template>
