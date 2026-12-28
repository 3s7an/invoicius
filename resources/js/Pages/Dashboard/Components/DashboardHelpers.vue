<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import HelperAvatar from '@/Components/HelperAvatar.vue';
import DashboardPanel from '@/Pages/Dashboard/Components/DashboardPanel.vue';
import { formatDate } from '@/utils/formatters';
import type { DashboardAutomatization } from '../Utils/types';

const { t } = useI18n();

defineProps<{
    automatizations: DashboardAutomatization[]
}>();
</script>

<template>
    <DashboardPanel :title="t('dashboard.helpers.title')">
        <template #actions>
            <Link :href="route('automatizations.index')" class="btn-text text-sm">
                {{ t('dashboard.helpers.manage') }}
            </Link>
        </template>

        <ul>
            <li v-for="helper in automatizations" :key="helper.type" class="flex items-center gap-3 px-5 py-2.5">
                <HelperAvatar :type="helper.type" class="h-10 w-10" />
                <div class="min-w-0 flex-1">
                    <p class="text-[15px] font-semibold text-gray-900">{{ helper.label }}</p>
                    <p class="text-[13px] text-gray-600">
                        {{ helper.next_run
                            ? t('dashboard.helpers.next', { date: formatDate(helper.next_run) })
                            : t(`dashboard.helpers.hints.${helper.type}`) }}
                    </p>
                </div>
                <span
                    v-if="helper.active_count > 0"
                    class="flex shrink-0 items-center gap-1.5 text-[13px] font-medium text-gray-700"
                >
                    <span class="h-2 w-2 rounded-full bg-success" />
                    {{ t('dashboard.helpers.active') }}
                </span>
                <Link v-else :href="route('automatizations.index')" class="shrink-0 btn-text text-sm">
                    {{ t('dashboard.helpers.turnOn') }}
                </Link>
            </li>
        </ul>
    </DashboardPanel>
</template>
