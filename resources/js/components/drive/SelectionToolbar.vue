<script setup lang="ts">
import { useI18n } from 'vue-i18n';

defineProps<{
    isSelectionMode: boolean;
    selectedCount: number;
    maxSelect: number;
    hasSelectableItems: boolean;
}>();

const emit = defineEmits<{
    enterSelection: [];
    selectBatch: [];
    moveSelected: [];
    cancel: [];
}>();

const { t } = useI18n();
</script>

<template>
    <div v-if="!isSelectionMode" class="inline-flex items-center gap-1.5">
        <button
            v-if="hasSelectableItems"
            type="button"
            class="inline-flex items-center gap-1.5 h-7 px-2.5 rounded text-[11px] font-semibold bg-surface-container-low text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25"
            @click="emit('enterSelection')"
        >
            <iconify-icon icon="mdi:checkbox-multiple-blank-outline" class="text-sm"></iconify-icon>
            <span>{{ t('selection.select') }}</span>
        </button>

        <button
            v-if="hasSelectableItems"
            type="button"
            class="inline-flex items-center gap-1.5 h-7 px-2.5 rounded text-[11px] font-semibold bg-surface-container-low text-primary hover:bg-surface-container transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25"
            @click="emit('selectBatch')"
        >
            <iconify-icon icon="mdi:select-all" class="text-sm"></iconify-icon>
            <span>{{ t('selection.selectBatch', { max: maxSelect }) }}</span>
        </button>
    </div>

    <div
        v-else
        class="inline-flex items-center gap-2 px-2.5 py-1 rounded bg-surface-variant/70 border border-outline-variant/45 text-xs"
    >
        <span class="font-mono font-semibold text-primary tabular-nums">
            {{ t('selection.counter', { count: selectedCount, max: maxSelect }) }}
        </span>

        <button
            type="button"
            :disabled="selectedCount === 0"
            class="inline-flex items-center gap-1 h-6 px-2.5 rounded-sm bg-primary text-on-primary text-[11px] font-semibold hover:bg-primary-container transition-colors duration-150 disabled:opacity-40 disabled:cursor-not-allowed focus:outline-none focus:ring-1 focus:ring-primary/25"
            @click="emit('moveSelected')"
        >
            <iconify-icon icon="mdi:folder-move-outline" class="text-sm"></iconify-icon>
            <span>{{ t('selection.moveSelected') }}</span>
        </button>

        <button
            type="button"
            class="inline-flex items-center h-6 px-2 rounded-sm text-[11px] font-semibold text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25"
            @click="emit('cancel')"
        >
            {{ t('drive.cancel') }}
        </button>
    </div>
</template>
