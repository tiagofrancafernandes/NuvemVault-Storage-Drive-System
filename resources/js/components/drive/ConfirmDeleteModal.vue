<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import type { DriveItem } from '@/types';

defineProps<{
    item: DriveItem | null;
}>();

const emit = defineEmits<{
    close: [];
    confirm: [];
}>();

const { t } = useI18n();
</script>

<template>
    <div v-if="item" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
        <div
            class="w-full max-w-sm rounded-2xl bg-surface-container-lowest border border-outline-variant p-6 shadow-xl space-y-4"
        >
            <div class="flex items-center gap-3">
                <div
                    class="w-10 h-10 rounded-full bg-error-container text-error flex items-center justify-center shrink-0"
                >
                    <iconify-icon icon="mdi:delete-alert-outline" class="text-xl"></iconify-icon>
                </div>
                <h3 class="font-display font-semibold text-base">{{ t('drive.confirmDeleteTitle') }}</h3>
            </div>

            <p class="text-xs text-on-surface-variant leading-relaxed">
                {{ t('drive.confirmDeleteBody', { name: item.name }) }}
            </p>

            <div class="flex justify-end gap-2 pt-2">
                <button
                    type="button"
                    class="px-4 py-2 rounded-lg text-xs font-semibold text-on-surface-variant hover:bg-surface-container-low"
                    @click="emit('close')"
                >
                    {{ t('drive.cancel') }}
                </button>
                <button
                    type="button"
                    class="px-4 py-2 rounded-lg bg-error text-on-error text-xs font-semibold hover:opacity-90"
                    @click="emit('confirm')"
                >
                    {{ t('drive.confirm') }}
                </button>
            </div>
        </div>
    </div>
</template>
