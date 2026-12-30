<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import { useUiPreferences } from '@/composables/useUiPreferences';

const { t } = useI18n();
const { driveViewMode, showGridPreviews, setDriveViewMode, toggleGridPreviews } = useUiPreferences();
</script>

<template>
    <div class="inline-flex items-center gap-1.5">
        <button
            v-if="driveViewMode === 'grid'"
            type="button"
            :title="showGridPreviews ? t('ui.hideThumbnails') : t('ui.showThumbnails')"
            :class="[
                'w-7 h-7 rounded inline-flex items-center justify-center transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                {
                    'bg-surface-container-low text-primary': showGridPreviews,
                    'bg-surface-container-low text-on-surface-variant hover:text-on-surface': !showGridPreviews,
                },
            ]"
            @click="toggleGridPreviews"
        >
            <iconify-icon
                :icon="showGridPreviews ? 'mdi:image-outline' : 'mdi:image-off-outline'"
                class="text-base"
            ></iconify-icon>
        </button>

        <div
            class="inline-flex items-center rounded bg-surface-container-low p-0.5 gap-0.5"
            role="group"
            aria-label="View mode"
        >
            <button
                type="button"
                :title="t('ui.listView')"
                :class="[
                    'w-7 h-7 rounded-sm inline-flex items-center justify-center transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                    {
                        'bg-surface-container-lowest text-primary shadow-xs': driveViewMode === 'table',
                        'text-on-surface-variant hover:text-on-surface': driveViewMode !== 'table',
                    },
                ]"
                @click="setDriveViewMode('table')"
            >
                <iconify-icon icon="mdi:format-list-bulleted" class="text-base"></iconify-icon>
            </button>

            <button
                type="button"
                :title="t('ui.gridView')"
                :class="[
                    'w-7 h-7 rounded-sm inline-flex items-center justify-center transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                    {
                        'bg-surface-container-lowest text-primary shadow-xs': driveViewMode === 'grid',
                        'text-on-surface-variant hover:text-on-surface': driveViewMode !== 'grid',
                    },
                ]"
                @click="setDriveViewMode('grid')"
            >
                <iconify-icon icon="mdi:view-grid-outline" class="text-base"></iconify-icon>
            </button>
        </div>
    </div>
</template>
