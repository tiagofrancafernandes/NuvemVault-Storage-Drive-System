<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import PermissionBadge from '@/components/common/PermissionBadge.vue';
import { useUiPreferences } from '@/composables/useUiPreferences';
import type { DriveItem } from '@/types';
import { fileIcon, formatBytes, formatDate, previewKind } from '@/utils/format';

const props = withDefaults(
    defineProps<{
        items: DriveItem[];
        locale: string;
        isSelectionMode?: boolean;
        selectedUuids?: Set<string>;
        isLimitReached?: boolean;
        dragOverFolderUuid?: string | null;
    }>(),
    {
        isSelectionMode: false,
        selectedUuids: () => new Set<string>(),
        isLimitReached: false,
        dragOverFolderUuid: null,
    }
);

const emit = defineEmits<{
    open: [item: DriveItem];
    contextmenu: [event: MouseEvent, item: DriveItem];
    toggleSelect: [item: DriveItem];
    dragStart: [event: DragEvent, item: DriveItem];
    dragOverFolder: [event: DragEvent, folder: DriveItem];
    dragLeaveFolder: [];
    dropOnFolder: [event: DragEvent, folder: DriveItem];
}>();

const { t } = useI18n();
const { showGridPreviews } = useUiPreferences();

const folders = computed(() => props.items.filter((item) => item.type === 'folder'));
const files = computed(() => props.items.filter((item) => item.type !== 'folder'));

function canEdit(item: DriveItem): boolean {
    return item.permission === 'editor' || item.permission === 'owner';
}

function isSelected(item: DriveItem): boolean {
    return props.selectedUuids.has(item.uuid);
}

function isCheckboxDisabled(item: DriveItem): boolean {
    if (!canEdit(item)) {
        return true;
    }

    return !isSelected(item) && props.isLimitReached;
}

function handleCardClick(item: DriveItem) {
    if (props.isSelectionMode) {
        if (!isCheckboxDisabled(item)) {
            emit('toggleSelect', item);
        }
        return;
    }

    emit('open', item);
}

function inlineMediaKind(item: DriveItem): 'image' | 'video' | null {
    if (!showGridPreviews.value || item.is_quarantined) {
        return null;
    }

    const target = item.type === 'symlink' && item.target ? item.target : item;
    if (item.type === 'symlink' && item.target?.is_missing) {
        return null;
    }

    const kind = previewKind(target.extension, target.mime_type);
    if (kind === 'image' || kind === 'video') {
        return kind;
    }

    return null;
}

function streamUrl(item: DriveItem): string {
    return route('drive.items.stream', item.uuid);
}
</script>

<template>
    <div class="p-4 space-y-5">
        <!-- Folders Section (grouped at the top, Google Drive style) -->
        <section v-if="folders.length" class="space-y-2">
            <h3 class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">Pastas</h3>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5 gap-2.5">
                <div
                    v-for="folder in folders"
                    :key="folder.uuid"
                    :draggable="canEdit(folder)"
                    :class="[
                        'group flex items-center justify-between gap-2 px-3 py-2.5 rounded-md border transition-colors duration-150 cursor-pointer',
                        {
                            'bg-primary/10 border-primary/50 ring-1 ring-primary/30':
                                dragOverFolderUuid === folder.uuid,
                            'bg-primary/5 border-primary/40': isSelected(folder) && dragOverFolderUuid !== folder.uuid,
                            'bg-surface border-outline-variant/40 hover:bg-surface-container-low/80 hover:border-outline-variant/70':
                                !isSelected(folder) && dragOverFolderUuid !== folder.uuid,
                        },
                    ]"
                    @click="handleCardClick(folder)"
                    @contextmenu="emit('contextmenu', $event, folder)"
                    @dragstart="emit('dragStart', $event, folder)"
                    @dragover.prevent="emit('dragOverFolder', $event, folder)"
                    @dragleave="emit('dragLeaveFolder')"
                    @drop.prevent="emit('dropOnFolder', $event, folder)"
                >
                    <div class="flex items-center gap-2 min-w-0">
                        <input
                            v-if="isSelectionMode"
                            type="checkbox"
                            :checked="isSelected(folder)"
                            :disabled="isCheckboxDisabled(folder)"
                            class="rounded-sm border-outline-variant text-primary shrink-0 disabled:opacity-40"
                            @click.stop="emit('toggleSelect', folder)"
                        />
                        <div
                            class="w-7 h-7 rounded flex items-center justify-center text-white shrink-0"
                            :style="{ backgroundColor: folder.color || '#0037B0' }"
                        >
                            <iconify-icon :icon="folder.icon || 'mdi:folder'" class="text-base"></iconify-icon>
                        </div>
                        <span class="text-xs font-semibold text-on-surface truncate" :title="folder.name">
                            {{ folder.name }}
                        </span>
                    </div>

                    <button
                        v-if="!isSelectionMode"
                        type="button"
                        class="w-6 h-6 rounded inline-flex items-center justify-center text-on-surface-variant opacity-70 group-hover:opacity-100 hover:bg-surface-container transition-colors duration-150 shrink-0 focus:outline-none focus:ring-1 focus:ring-primary/25"
                        @click.stop="emit('contextmenu', $event, folder)"
                    >
                        <iconify-icon icon="mdi:dots-vertical" class="text-base"></iconify-icon>
                    </button>
                </div>
            </div>
        </section>

        <!-- Square File & Symlink Cards -->
        <section v-if="files.length" class="space-y-2">
            <h3
                v-if="folders.length"
                class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant"
            >
                Arquivos
            </h3>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5 gap-3">
                <div
                    v-for="item in files"
                    :key="item.uuid"
                    :draggable="canEdit(item)"
                    :class="[
                        'group aspect-square flex flex-col p-2.5 rounded-md border transition-colors duration-150 cursor-pointer overflow-hidden',
                        {
                            'bg-primary/5 border-primary/40 ring-1 ring-primary/20': isSelected(item),
                            'bg-surface border-outline-variant/40 hover:bg-surface-container-low/70 hover:border-outline-variant/80':
                                !isSelected(item),
                        },
                    ]"
                    @click="handleCardClick(item)"
                    @contextmenu="emit('contextmenu', $event, item)"
                    @dragstart="emit('dragStart', $event, item)"
                >
                    <!-- Top: checkbox/icon + title + menu -->
                    <div class="flex items-center justify-between gap-1.5 shrink-0 pb-2">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <input
                                v-if="isSelectionMode"
                                type="checkbox"
                                :checked="isSelected(item)"
                                :disabled="isCheckboxDisabled(item)"
                                class="rounded-sm border-outline-variant text-primary shrink-0 disabled:opacity-40"
                                @click.stop="emit('toggleSelect', item)"
                            />
                            <iconify-icon
                                :icon="
                                    item.type === 'symlink'
                                        ? 'mdi:link-variant'
                                        : fileIcon(item.extension, item.mime_type).icon
                                "
                                class="text-sm shrink-0"
                                :style="{
                                    color:
                                        item.type === 'symlink'
                                            ? '#006C4A'
                                            : fileIcon(item.extension, item.mime_type).color,
                                }"
                            ></iconify-icon>
                            <span class="text-xs font-semibold text-on-surface truncate" :title="item.name">
                                {{ item.name }}
                            </span>
                        </div>

                        <button
                            v-if="!isSelectionMode"
                            type="button"
                            class="w-6 h-6 rounded inline-flex items-center justify-center text-on-surface-variant opacity-70 group-hover:opacity-100 hover:bg-surface-container transition-colors duration-150 shrink-0 focus:outline-none focus:ring-1 focus:ring-primary/25"
                            @click.stop="emit('contextmenu', $event, item)"
                        >
                            <iconify-icon icon="mdi:dots-vertical" class="text-sm"></iconify-icon>
                        </button>
                    </div>

                    <!-- Middle: inline preview (if enabled) or centered icon -->
                    <div
                        class="flex-1 min-h-0 rounded bg-surface-container-low overflow-hidden flex items-center justify-center"
                    >
                        <img
                            v-if="inlineMediaKind(item) === 'image'"
                            :src="streamUrl(item)"
                            :alt="item.name"
                            loading="lazy"
                            class="w-full h-full object-cover pointer-events-none"
                        />
                        <video
                            v-else-if="inlineMediaKind(item) === 'video'"
                            :src="streamUrl(item)"
                            preload="metadata"
                            muted
                            playsinline
                            class="w-full h-full object-cover pointer-events-none"
                        ></video>
                        <iconify-icon
                            v-else-if="item.type === 'symlink'"
                            icon="mdi:link-variant"
                            class="text-5xl text-secondary"
                        ></iconify-icon>
                        <iconify-icon
                            v-else
                            :icon="fileIcon(item.extension, item.mime_type).icon"
                            class="text-5xl"
                            :style="{ color: fileIcon(item.extension, item.mime_type).color }"
                        ></iconify-icon>
                    </div>

                    <!-- Bottom: compact metadata -->
                    <div
                        class="pt-2 shrink-0 flex items-center justify-between gap-1 text-[10px] font-mono text-on-surface-variant tabular-nums"
                    >
                        <span>
                            {{
                                item.type === 'file'
                                    ? formatBytes(item.size_bytes, locale)
                                    : formatDate(item.updated_at, locale)
                            }}
                        </span>
                        <div class="flex items-center gap-1">
                            <span
                                v-if="item.type === 'symlink'"
                                :class="[
                                    'px-1 py-0.5 rounded-sm text-[9px] font-semibold',
                                    {
                                        'bg-error-container text-on-error-container': item.target?.is_missing,
                                        'bg-secondary-container/70 text-on-secondary-container':
                                            !item.target?.is_missing,
                                    },
                                ]"
                            >
                                {{ item.target?.is_missing ? t('drive.targetMissing') : t('drive.symlinkBadge') }}
                            </span>
                            <iconify-icon
                                v-if="item.has_public_link"
                                icon="mdi:earth"
                                class="text-xs text-secondary"
                                title="Link público"
                            ></iconify-icon>
                            <iconify-icon
                                v-if="item.is_quarantined"
                                icon="mdi:shield-alert"
                                class="text-xs text-error"
                                title="Quarentena"
                            ></iconify-icon>
                            <PermissionBadge v-if="item.permission !== 'owner'" :permission="item.permission" />
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
