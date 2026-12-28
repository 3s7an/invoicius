<script setup lang="ts">
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
</script>

<template>
    <button type="button" class="icon-button shrink-0" :aria-label="t('common.close')">
        <i class="pi pi-times" aria-hidden="true" />
    </button>
</template>
