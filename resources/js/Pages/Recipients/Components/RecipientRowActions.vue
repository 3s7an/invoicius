<script setup lang="ts">
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppMenu, { type AppMenuItem } from '@/Components/AppMenu.vue';
import { useConfirm } from '@/composables/useConfirm';
import { recipientName } from '../Utils/recipientName';
import type { RecipientResource } from '@/types';

const { t } = useI18n();
const { confirm } = useConfirm();

const props = defineProps<{ recipient: RecipientResource }>();

const emit = defineEmits<{ edit: [] }>();

const items = computed<AppMenuItem[]>(() => [
    { label: t('common.edit'), icon: 'pencil', action: () => emit('edit') },
    { label: t('common.delete'), icon: 'trash', danger: true, action: confirmDelete },
]);

async function confirmDelete(): Promise<void> {
    const confirmed = await confirm({
        title: t('recipients.table.deleteTitle', { name: recipientName(props.recipient) }),
        message: t('recipients.table.deleteMessage'),
        confirmLabel: t('recipients.table.deleteButton'),
    });

    if (confirmed) router.delete(route('recipients.destroy', props.recipient.id), { preserveScroll: true });
}
</script>

<template>
    <div class="flex justify-end" @click.stop>
        <AppMenu v-slot="{ toggle, open }" :items="items">
            <button
                type="button"
                class="icon-button"
                :title="t('common.moreActions')"
                :aria-label="`${t('common.moreActions')}: ${recipientName(recipient)}`"
                aria-haspopup="menu"
                :aria-expanded="open"
                @click="toggle"
            >
                <i class="pi pi-ellipsis-v" aria-hidden="true" />
            </button>
        </AppMenu>
    </div>
</template>
