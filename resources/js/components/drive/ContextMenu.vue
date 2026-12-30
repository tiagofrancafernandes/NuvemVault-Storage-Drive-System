<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import type { DriveItem, SharePermission } from '@/types';

const props = withDefaults(
    defineProps<{
        visible: boolean;
        x: number;
        y: number;
        item: DriveItem | null;
        areaPermission: SharePermission;
        isSelectionMode?: boolean;
        selectedCount?: number;
        maxSelect?: number;
        hasSelectableItems?: boolean;
        isItemSelected?: boolean;
    }>(),
    {
        isSelectionMode: false,
        selectedCount: 0,
        maxSelect: 100,
        hasSelectableItems: false,
        isItemSelected: false,
    }
);

const emit = defineEmits<{
    close: [];
    action: [name: string, item: DriveItem | null];
}>();

const { t } = useI18n();

const canEditItem = computed(() => {
    const p = props.item ? props.item.permission : props.areaPermission;

    return p === 'editor' || p === 'owner';
});

const isOwner = computed(() => props.item?.permission === 'owner');
</script>

<template>
    <div v-if="visible" class="fixed inset-0 z-40" @click="emit('close')" @contextmenu.prevent="emit('close')">
        <div
            class="fixed z-50 w-56 rounded-md bg-surface-container-lowest border border-outline-variant/50 shadow-xl py-1.5 text-xs font-medium"
            :style="{ top: `${y}px`, left: `${x}px` }"
            @click.stop
        >
            <!-- Empty Area Context Menu -->
            <template v-if="!item">
                <template v-if="canEditItem">
                    <button
                        type="button"
                        class="w-full px-3.5 py-2 flex items-center gap-2.5 hover:bg-surface-container-low"
                        @click="emit('action', 'new-folder', null)"
                    >
                        <iconify-icon icon="mdi:folder-plus-outline" class="text-base text-primary"></iconify-icon>
                        {{ t('drive.newFolder') }}
                    </button>
                    <button
                        type="button"
                        class="w-full px-3.5 py-2 flex items-center gap-2.5 hover:bg-surface-container-low"
                        @click="emit('action', 'upload', null)"
                    >
                        <iconify-icon icon="mdi:upload" class="text-base text-primary"></iconify-icon>
                        {{ t('drive.upload') }}
                    </button>
                    <button
                        type="button"
                        class="w-full px-3.5 py-2 flex items-center gap-2.5 hover:bg-surface-container-low"
                        @click="emit('action', 'new-symlink', null)"
                    >
                        <iconify-icon icon="mdi:link-variant-plus" class="text-base text-secondary"></iconify-icon>
                        {{ t('drive.newSymlink') }}
                    </button>
                </template>
                <div v-else class="px-3.5 py-2 text-on-surface-variant italic">{{ t('ui.readOnly') }}</div>

                <template v-if="hasSelectableItems || isSelectionMode">
                    <div class="my-1 border-t border-outline-variant/40"></div>
                    <template v-if="!isSelectionMode">
                        <button
                            type="button"
                            class="w-full px-3.5 py-2 flex items-center gap-2.5 hover:bg-surface-container-low"
                            @click="emit('action', 'enter-selection', null)"
                        >
                            <iconify-icon icon="mdi:checkbox-multiple-blank-outline" class="text-base"></iconify-icon>
                            {{ t('selection.select') }}
                        </button>
                        <button
                            type="button"
                            class="w-full px-3.5 py-2 flex items-center gap-2.5 hover:bg-surface-container-low text-primary"
                            @click="emit('action', 'select-batch', null)"
                        >
                            <iconify-icon icon="mdi:select-all" class="text-base"></iconify-icon>
                            {{ t('selection.selectBatch', { max: maxSelect }) }}
                        </button>
                    </template>
                    <template v-else>
                        <button
                            v-if="selectedCount > 0"
                            type="button"
                            class="w-full px-3.5 py-2 flex items-center gap-2.5 hover:bg-surface-container-low text-primary font-semibold"
                            @click="emit('action', 'move-selected', null)"
                        >
                            <iconify-icon icon="mdi:folder-move-outline" class="text-base"></iconify-icon>
                            {{ t('selection.moveSelectedCount', { count: selectedCount }) }}
                        </button>
                        <button
                            v-else
                            type="button"
                            class="w-full px-3.5 py-2 flex items-center gap-2.5 hover:bg-surface-container-low text-primary"
                            @click="emit('action', 'select-batch', null)"
                        >
                            <iconify-icon icon="mdi:select-all" class="text-base"></iconify-icon>
                            {{ t('selection.selectBatch', { max: maxSelect }) }}
                        </button>
                        <button
                            type="button"
                            class="w-full px-3.5 py-2 flex items-center gap-2.5 hover:bg-surface-container-low text-on-surface-variant"
                            @click="emit('action', 'cancel-selection', null)"
                        >
                            <iconify-icon icon="mdi:close-circle-outline" class="text-base"></iconify-icon>
                            {{ t('selection.cancel') }}
                        </button>
                    </template>
                </template>
            </template>

            <!-- Item Context Menu (file / folder / symlink) -->
            <template v-else>
                <template v-if="isSelectionMode && selectedCount > 0">
                    <button
                        type="button"
                        class="w-full px-3.5 py-2 flex items-center gap-2.5 hover:bg-surface-container-low text-primary font-semibold"
                        @click="emit('action', 'move-selected', item)"
                    >
                        <iconify-icon icon="mdi:folder-move-outline" class="text-base"></iconify-icon>
                        {{ t('selection.moveSelectedCount', { count: selectedCount }) }}
                    </button>
                    <button
                        type="button"
                        class="w-full px-3.5 py-2 flex items-center gap-2.5 hover:bg-surface-container-low text-on-surface-variant"
                        @click="emit('action', 'cancel-selection', item)"
                    >
                        <iconify-icon icon="mdi:close-circle-outline" class="text-base"></iconify-icon>
                        {{ t('selection.cancel') }}
                    </button>
                    <div class="my-1 border-t border-outline-variant/40"></div>
                </template>

                <button
                    v-if="item.type !== 'folder'"
                    type="button"
                    class="w-full px-3.5 py-2 flex items-center gap-2.5 hover:bg-surface-container-low"
                    @click="emit('action', 'preview', item)"
                >
                    <iconify-icon icon="mdi:eye-outline" class="text-base text-primary"></iconify-icon>
                    {{ t('drive.preview') }}
                </button>
                <button
                    v-if="item.type === 'folder'"
                    type="button"
                    class="w-full px-3.5 py-2 flex items-center gap-2.5 hover:bg-surface-container-low"
                    @click="emit('action', 'open', item)"
                >
                    <iconify-icon icon="mdi:folder-open-outline" class="text-base text-primary"></iconify-icon>
                    {{ t('ui.openFolder') }}
                </button>
                <button
                    v-if="item.type === 'file'"
                    type="button"
                    class="w-full px-3.5 py-2 flex items-center gap-2.5 hover:bg-surface-container-low"
                    @click="emit('action', 'download', item)"
                >
                    <iconify-icon icon="mdi:download" class="text-base"></iconify-icon>
                    {{ t('drive.download') }}
                </button>
                <button
                    v-if="isOwner"
                    type="button"
                    class="w-full px-3.5 py-2 flex items-center gap-2.5 hover:bg-surface-container-low"
                    @click="emit('action', 'share', item)"
                >
                    <iconify-icon icon="mdi:share-variant-outline" class="text-base text-secondary"></iconify-icon>
                    {{ t('drive.share') }}
                </button>
                <button
                    v-if="item.type === 'folder' && isOwner"
                    type="button"
                    class="w-full px-3.5 py-2 flex items-center gap-2.5 hover:bg-surface-container-low"
                    @click="emit('action', 'toggle-pin', item)"
                >
                    <iconify-icon
                        :icon="item.is_pinned ? 'mdi:pin-off-outline' : 'mdi:pin-outline'"
                        class="text-base"
                    ></iconify-icon>
                    {{ item.is_pinned ? t('drive.unpin') : t('drive.pin') }}
                </button>

                <template v-if="canEditItem">
                    <div class="my-1 border-t border-outline-variant/40"></div>
                    <button
                        type="button"
                        class="w-full px-3.5 py-2 flex items-center gap-2.5 hover:bg-surface-container-low"
                        @click="emit('action', 'select-item', item)"
                    >
                        <iconify-icon
                            :icon="isItemSelected ? 'mdi:checkbox-marked' : 'mdi:checkbox-blank-outline'"
                            class="text-base text-primary"
                        ></iconify-icon>
                        {{ isItemSelected ? t('selection.unselect') : t('selection.select') }}
                    </button>
                    <button
                        type="button"
                        class="w-full px-3.5 py-2 flex items-center gap-2.5 hover:bg-surface-container-low"
                        @click="emit('action', 'rename', item)"
                    >
                        <iconify-icon icon="mdi:pencil-outline" class="text-base"></iconify-icon>
                        {{ t('drive.rename') }}
                    </button>
                    <button
                        type="button"
                        class="w-full px-3.5 py-2 flex items-center gap-2.5 hover:bg-surface-container-low"
                        @click="emit('action', 'move', item)"
                    >
                        <iconify-icon icon="mdi:folder-move-outline" class="text-base"></iconify-icon>
                        {{ t('drive.move') }}
                    </button>
                    <button
                        type="button"
                        class="w-full px-3.5 py-2 flex items-center gap-2.5 text-error hover:bg-error-container/40"
                        @click="emit('action', 'delete', item)"
                    >
                        <iconify-icon icon="mdi:delete-outline" class="text-base"></iconify-icon>
                        {{ t('drive.delete') }}
                    </button>
                </template>
            </template>
        </div>
    </div>
</template>
