<script setup lang="ts">
import { ref } from 'vue';
import Menu from 'primevue/menu';

export interface AppMenuItem {
    label: string
    /** PrimeIcons name; use either an icon or a colour dot. */
    icon?: string
    dot?: string
    selected?: boolean
    danger?: boolean
    action: () => void
}

const props = defineProps<{ items: AppMenuItem[] }>();

const menu = ref<InstanceType<typeof Menu> | null>(null);
const open = ref(false);

function toggle(event: Event): void {
    menu.value?.toggle(event);
}
</script>

<template>
    <slot :toggle="toggle" :open="open" />

    <Menu
        ref="menu"
        popup
        class="app-menu"
        :model="props.items.map((item) => ({ label: item.label, command: item.action, item }))"
        @show="open = true"
        @hide="open = false"
    >
        <!-- PrimeVue needs the link attributes to choose the item with Enter or Space. -->
        <template #item="{ item: { item }, props: { action } }">
            <a v-bind="action" class="app-menu__item" :class="{ 'app-menu__item--danger': item.danger }">
                <span v-if="item.dot" class="mx-[3px] h-2.5 w-2.5 shrink-0 rounded-[3px]" :style="{ background: item.dot }" />
                <i v-else-if="item.icon" :class="`pi pi-${item.icon}`" class="text-sm" aria-hidden="true" />
                <span class="flex-1">{{ item.label }}</span>
                <i v-if="item.selected" class="pi pi-check text-xs text-primary" aria-hidden="true" />
            </a>
        </template>
    </Menu>
</template>
