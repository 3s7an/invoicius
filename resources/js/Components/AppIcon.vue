<script setup lang="ts">
export type AppIconName = 'dashboard' | 'invoices' | 'recipients' | 'automatizations' | 'bob';

withDefaults(defineProps<{
    name: AppIconName
    /** On the dark menu the back shapes are lighter, so they do not blend with it. */
    tone?: 'light' | 'dark'
}>(), { tone: 'light' });

const GEAR_ANGLES = [0, 45, 90, 135];
</script>

<template>
    <svg
        viewBox="0 0 96 96"
        xmlns="http://www.w3.org/2000/svg"
        fill="none"
        aria-hidden="true"
        class="app-icon"
        :class="{ 'app-icon--dark': tone === 'dark' }"
    >
        <template v-if="name === 'dashboard'">
            <path d="M16 40h64v40a8 8 0 0 1-8 8H24a8 8 0 0 1-8-8z" fill="var(--house)" />
            <path d="M43 9.5a8 8 0 0 1 10 0l36 30c5 4 2 11-4 11H11c-6 0-9-7-4-11z" fill="var(--roof)" />
            <path d="M38 88V66h20v22z" fill="#047857" />
        </template>

        <template v-else-if="name === 'invoices'">
            <rect x="30" y="6" width="54" height="70" rx="9" fill="var(--sheet)" />
            <path d="M20 18h32l20 20v44a8 8 0 0 1-8 8H20a8 8 0 0 1-8-8V26a8 8 0 0 1 8-8z" fill="#38bdf8" />
            <path d="M52 18l20 20H58a6 6 0 0 1-6-6z" fill="#e0f2fe" />
            <path d="M25 50h20M25 64h34M25 78h34" stroke="#e0f2fe" stroke-width="6" stroke-linecap="round" />
        </template>

        <template v-else-if="name === 'recipients'">
            <circle cx="66" cy="28" r="17" fill="var(--person)" />
            <path d="M40 82c0-20 10-31 26-31s26 11 26 31z" fill="var(--person)" />
            <circle cx="36" cy="36" r="26" fill="#a78bfa" />
            <path d="M4 90c0-17 12-25 32-25s32 8 32 25z" fill="#8b5cf6" />
        </template>

        <template v-else-if="name === 'bob'">
            <path d="M48 20V9" stroke="var(--antenna)" stroke-width="7" stroke-linecap="round" />
            <circle cx="48" cy="9" r="8" fill="var(--antenna)" />
            <path d="M8 46v20M88 46v20" stroke="var(--antenna)" stroke-width="9" stroke-linecap="round" />
            <rect x="14" y="20" width="68" height="68" rx="22" fill="#fb7a5c" />
            <rect x="24" y="34" width="48" height="38" rx="15" fill="#431407" />
            <circle cx="38" cy="50" r="5.5" fill="#fff" />
            <circle cx="58" cy="50" r="5.5" fill="#fff" />
            <path d="M41 61q7 5 14 0" stroke="#fff" stroke-width="4" stroke-linecap="round" />
        </template>

        <template v-else>
            <path
                d="M44 6C23 6 8 21 8 41c0 11 5 20 13 26v23h37V78h9c6 0 9-3 9-9V57h7c4 0 5-3 4-6l-8-15C76 18 63 6 44 6z"
                fill="#f2b84b"
            />
            <g fill="#5c3b06">
                <rect
                    v-for="angle in GEAR_ANGLES"
                    :key="angle"
                    x="38"
                    y="18"
                    width="10"
                    height="44"
                    rx="3"
                    :transform="`rotate(${angle} 43 40)`"
                />
                <circle cx="43" cy="40" r="16" />
            </g>
            <circle cx="43" cy="40" r="7.5" fill="#f2b84b" />
        </template>
    </svg>
</template>

<style scoped>
.app-icon {
    --house: #34d399;
    --roof: #059669;
    --sheet: #0369a1;
    --person: #6d28d9;
    --antenna: #c2410c;
}
.app-icon--dark {
    --house: #a7f3d0;
    --roof: #34d399;
    --sheet: #bae6fd;
    --person: #ddd6fe;
    --antenna: #fed7aa;
}
</style>
