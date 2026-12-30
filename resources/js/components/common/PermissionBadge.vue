<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import type { SharePermission } from '@/types';

const props = defineProps<{
    permission: SharePermission | string;
}>();

const { t } = useI18n();

const badgeClass = computed(() => {
    switch (props.permission) {
        case 'owner':
            return 'bg-primary text-on-primary';
        case 'editor':
            return 'bg-secondary-container text-on-secondary-container';
        case 'commenter':
            return 'bg-surface-variant text-on-surface-variant';
        default:
            return 'bg-surface-container-high text-on-surface-variant';
    }
});
</script>

<template>
    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold" :class="badgeClass">
        {{ t(`permissions.${permission}`) }}
    </span>
</template>
