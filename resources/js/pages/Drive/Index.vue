<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import DriveLayout from '@/layouts/DriveLayout.vue';
import PermissionBadge from '@/components/common/PermissionBadge.vue';
import FolderModal from '@/components/drive/FolderModal.vue';
import MoveTreeModal from '@/components/drive/MoveTreeModal.vue';
import ShareModal from '@/components/drive/ShareModal.vue';
import SymlinkModal from '@/components/drive/SymlinkModal.vue';
import ConfirmDeleteModal from '@/components/drive/ConfirmDeleteModal.vue';
import ContextMenu from '@/components/drive/ContextMenu.vue';
import DriveItemsGrid from '@/components/drive/DriveItemsGrid.vue';
import SelectionToolbar from '@/components/drive/SelectionToolbar.vue';
import ViewModeToggle from '@/components/drive/ViewModeToggle.vue';
import FilePreviewModal from '@/components/previews/FilePreviewModal.vue';
import { useUiPreferences } from '@/composables/useUiPreferences';
import { readPreviewParams, syncPreviewUrl } from '@/composables/usePreviewUrl';
import type { BreadcrumbItem, DriveItem, PageProps, SharePermission } from '@/types';
import { fileIcon, formatBytes, formatDate } from '@/utils/format';

const props = defineProps<{
    currentFolder: DriveItem | null;
    currentPermission: SharePermission;
    breadcrumbs: BreadcrumbItem[];
    pinnedFolders: DriveItem[];
    items: DriveItem[];
    filter: string;
    search: string;
    teams: Array<{ id: number; name: string }>;
}>();

const page = usePage<PageProps>();
const { t } = useI18n();
const { driveViewMode } = useUiPreferences();
const locale = computed(() => page.props.locale || 'pt-BR');

const searchQuery = ref(props.search || '');
const fileInput = ref<HTMLInputElement | null>(null);

const folderModalOpen = ref(false);
const editingFolder = ref<DriveItem | null>(null);
const symlinkModalOpen = ref(false);
const moveItem = ref<DriveItem | null>(null);
const moveBatchItems = ref<DriveItem[]>([]);
const shareItem = ref<DriveItem | null>(null);
const deleteItem = ref<DriveItem | null>(null);
const previewItem = ref<DriveItem | null>(null);
const isPreviewFullscreen = ref(false);
const isCommentsOpen = ref(false);

const MAX_BATCH_SELECT = 100;
const isSelectionMode = ref(false);
const selectedUuids = ref<Set<string>>(new Set());
const dragOverTargetUuid = ref<string | null>(null);

const selectableItems = computed(() =>
    props.items.filter((it) => it.permission === 'editor' || it.permission === 'owner')
);
const isLimitReached = computed(() => selectedUuids.value.size >= MAX_BATCH_SELECT);

function canEditItem(item: DriveItem): boolean {
    return item.permission === 'editor' || item.permission === 'owner';
}

function enterSelectionMode() {
    isSelectionMode.value = true;
    selectedUuids.value = new Set();
}

function selectBatch100() {
    isSelectionMode.value = true;
    const next = new Set<string>();
    for (const item of selectableItems.value) {
        if (next.size >= MAX_BATCH_SELECT) {
            break;
        }
        next.add(item.uuid);
    }
    selectedUuids.value = next;
}

function cancelSelectionMode() {
    isSelectionMode.value = false;
    selectedUuids.value = new Set();
}

function toggleSelectItem(item: DriveItem) {
    if (!canEditItem(item)) {
        return;
    }

    const next = new Set(selectedUuids.value);
    if (next.has(item.uuid)) {
        next.delete(item.uuid);
    } else if (next.size < MAX_BATCH_SELECT) {
        next.add(item.uuid);
    }
    selectedUuids.value = next;
}

function openBatchMoveModal() {
    const selected = props.items.filter((it) => selectedUuids.value.has(it.uuid));
    if (selected.length === 0) {
        return;
    }
    moveBatchItems.value = selected;
}

function handleDragStart(event: DragEvent, item: DriveItem) {
    if (!canEditItem(item) || !event.dataTransfer) {
        event.preventDefault();
        return;
    }

    const uuids =
        selectedUuids.value.has(item.uuid) && selectedUuids.value.size > 0
            ? Array.from(selectedUuids.value)
            : [item.uuid];

    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('application/x-nv-items', JSON.stringify(uuids));
}

function handleDragOverTarget(event: DragEvent, targetUuid: string) {
    if (!event.dataTransfer) {
        return;
    }
    event.dataTransfer.dropEffect = 'move';
    dragOverTargetUuid.value = targetUuid;
}

function handleDragLeaveTarget() {
    dragOverTargetUuid.value = null;
}

function executeDropMove(event: DragEvent, destinationUuid: string | null) {
    dragOverTargetUuid.value = null;
    const raw = event.dataTransfer?.getData('application/x-nv-items');
    if (!raw) {
        return;
    }

    let uuids: string[] = [];
    try {
        uuids = JSON.parse(raw);
    } catch {
        return;
    }

    const filtered = uuids.filter((uuid) => uuid !== destinationUuid);
    if (filtered.length === 0) {
        return;
    }

    router.post(
        route('drive.items.move-batch'),
        { uuids: filtered, destination_uuid: destinationUuid },
        {
            onSuccess: () => {
                cancelSelectionMode();
            },
        }
    );
}

onMounted(() => {
    const { previewUuid, isFullscreen, isCommentsOpen: commentsFromUrl } = readPreviewParams();
    if (!previewUuid) {
        return;
    }

    const found = props.items.find((it) => it.uuid === previewUuid && it.type !== 'folder');
    if (found) {
        previewItem.value = found;
        isPreviewFullscreen.value = isFullscreen;
        isCommentsOpen.value = commentsFromUrl;
    }
});

watch([previewItem, isPreviewFullscreen, isCommentsOpen], ([item, full, commentsOpen]) => {
    syncPreviewUrl(item?.uuid ?? null, Boolean(item && full), Boolean(item && commentsOpen));
});

const ctx = ref<{ visible: boolean; x: number; y: number; item: DriveItem | null }>({
    visible: false,
    x: 0,
    y: 0,
    item: null,
});

const canWriteHere = computed(() => props.currentPermission === 'editor' || props.currentPermission === 'owner');
const demoPolicy = computed(() => page.props.demoPolicy);
const acceptAttr = computed(() =>
    demoPolicy.value ? demoPolicy.value.allowed_extensions.map((ext) => `.${ext}`).join(',') : undefined
);

function triggerSearch() {
    router.get(
        props.currentFolder ? route('drive.folder.show', props.currentFolder.uuid) : route('drive.index'),
        { q: searchQuery.value || undefined, filter: props.filter !== 'all' ? props.filter : undefined },
        { preserveState: true, replace: true }
    );
}

function openFilePicker() {
    fileInput.value?.click();
}

function handleFileUpload(event: Event) {
    const input = event.target as HTMLInputElement;
    if (!input.files || !input.files.length) return;

    const selectedFiles = Array.from(input.files);

    if (demoPolicy.value) {
        const maxBytes = demoPolicy.value.max_upload_size_mb * 1024 * 1024;
        const allowed = new Set(demoPolicy.value.allowed_extensions.map((e) => e.toLowerCase()));

        for (const file of selectedFiles) {
            const ext = file.name.split('.').pop()?.toLowerCase() || '';
            if (!allowed.has(ext)) {
                alert(`Extensão ".${ext}" não permitida na conta demo.`);
                if (fileInput.value) fileInput.value.value = '';
                return;
            }
            if (file.size > maxBytes) {
                alert(`Arquivo "${file.name}" excede o limite demo de ${demoPolicy.value.max_upload_size_mb} MB.`);
                if (fileInput.value) fileInput.value.value = '';
                return;
            }
        }
    }

    const formData = new FormData();
    selectedFiles.forEach((f) => formData.append('files[]', f));
    if (props.currentFolder) {
        formData.append('parent_uuid', props.currentFolder.uuid);
    }

    router.post(route('drive.items.upload'), formData, {
        forceFormData: true,
        onFinish: () => {
            if (fileInput.value) fileInput.value.value = '';
        },
    });
}

function openNewFolder() {
    editingFolder.value = null;
    folderModalOpen.value = true;
}

function handleFolderSubmit(payload: { name: string; icon: string; color: string }) {
    if (editingFolder.value) {
        router.patch(route('drive.items.update', editingFolder.value.uuid), payload, {
            onSuccess: () => (folderModalOpen.value = false),
        });
    } else {
        router.post(
            route('drive.folders.store'),
            { ...payload, parent_uuid: props.currentFolder?.uuid || null },
            { onSuccess: () => (folderModalOpen.value = false) }
        );
    }
}

function handleSymlinkSubmit(payload: { target_uuid: string; name: string }) {
    router.post(
        route('drive.items.symlink'),
        { ...payload, parent_uuid: props.currentFolder?.uuid || null },
        { onSuccess: () => (symlinkModalOpen.value = false) }
    );
}

function handleMoveConfirm(destinationUuid: string | null) {
    if (moveBatchItems.value.length > 0) {
        const uuids = moveBatchItems.value.map((it) => it.uuid);
        router.post(
            route('drive.items.move-batch'),
            { uuids, destination_uuid: destinationUuid },
            {
                onSuccess: () => {
                    moveBatchItems.value = [];
                    cancelSelectionMode();
                },
            }
        );
        return;
    }

    if (!moveItem.value) return;
    router.post(
        route('drive.items.move', moveItem.value.uuid),
        { destination_uuid: destinationUuid },
        { onSuccess: () => (moveItem.value = null) }
    );
}

function handleDeleteConfirm() {
    if (!deleteItem.value) return;
    router.delete(route('drive.items.destroy', deleteItem.value.uuid), {
        onSuccess: () => (deleteItem.value = null),
    });
}

function openItem(item: DriveItem) {
    if (item.type === 'folder') {
        router.visit(route('drive.folder.show', item.uuid));
    } else if (item.type === 'symlink') {
        if (!item.target || item.target.is_missing) return;
        if (item.target.type === 'folder' && item.target.uuid) {
            router.visit(route('drive.folder.show', item.target.uuid));
        } else {
            previewItem.value = item;
        }
    } else {
        previewItem.value = item;
    }
}

function openContextMenu(event: MouseEvent, item: DriveItem | null) {
    event.preventDefault();
    event.stopPropagation();
    ctx.value = {
        visible: true,
        x: Math.min(event.clientX, window.innerWidth - 230),
        y: Math.min(event.clientY, window.innerHeight - 280),
        item,
    };
}

function handleContextAction(action: string, item: DriveItem | null) {
    ctx.value.visible = false;
    if (action === 'new-folder') openNewFolder();
    else if (action === 'upload') openFilePicker();
    else if (action === 'new-symlink') symlinkModalOpen.value = true;
    else if (action === 'open' && item) openItem(item);
    else if (action === 'preview' && item) previewItem.value = item;
    else if (action === 'download' && item) window.location.href = route('drive.items.download', item.uuid);
    else if (action === 'share' && item) shareItem.value = item;
    else if (action === 'move' && item) moveItem.value = item;
    else if (action === 'delete' && item) deleteItem.value = item;
    else if (action === 'rename' && item) {
        editingFolder.value = item;
        folderModalOpen.value = true;
    } else if (action === 'toggle-pin' && item) {
        router.patch(route('drive.items.update', item.uuid), { is_pinned: !item.is_pinned });
    } else if (action === 'enter-selection') {
        enterSelectionMode();
    } else if (action === 'select-batch') {
        selectBatch100();
    } else if (action === 'select-item' && item) {
        isSelectionMode.value = true;
        toggleSelectItem(item);
    } else if (action === 'move-selected') {
        openBatchMoveModal();
    } else if (action === 'cancel-selection') {
        cancelSelectionMode();
    }
}
</script>

<template>
    <DriveLayout>
        <template #sidebar-actions>
            <input
                ref="fileInput"
                type="file"
                multiple
                :accept="acceptAttr"
                class="hidden"
                @change="handleFileUpload"
            />
            <div v-if="canWriteHere" class="flex flex-col gap-2">
                <button
                    type="button"
                    class="flex items-center justify-center gap-2 w-full py-2.5 px-4 rounded-md bg-primary text-on-primary text-sm font-semibold shadow-sm hover:bg-primary-container transition"
                    @click="openFilePicker"
                >
                    <iconify-icon icon="mdi:upload" class="text-lg"></iconify-icon>
                    {{ t('drive.upload') }}
                </button>
                <div class="grid grid-cols-2 gap-1.5">
                    <button
                        type="button"
                        class="flex items-center justify-center gap-1 py-1.5 px-2 rounded bg-surface-container-lowest border border-outline-variant/50 text-xs font-semibold hover:bg-surface-container transition"
                        @click="openNewFolder"
                    >
                        <iconify-icon icon="mdi:folder-plus-outline" class="text-sm text-primary"></iconify-icon>
                        Pasta
                    </button>
                    <button
                        type="button"
                        class="flex items-center justify-center gap-1 py-1.5 px-2 rounded bg-surface-container-lowest border border-outline-variant/50 text-xs font-semibold hover:bg-surface-container transition"
                        @click="symlinkModalOpen = true"
                    >
                        <iconify-icon icon="mdi:link-variant-plus" class="text-sm text-secondary"></iconify-icon>
                        Link
                    </button>
                </div>
            </div>
        </template>

        <template #header-left>
            <form class="relative w-full max-w-md" @submit.prevent="triggerSearch">
                <iconify-icon
                    icon="mdi:magnify"
                    class="absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-lg"
                ></iconify-icon>
                <input
                    v-model="searchQuery"
                    type="search"
                    :placeholder="t('drive.searchPlaceholder')"
                    class="w-full pl-9 pr-3 py-2 rounded border border-outline-variant/50 bg-surface text-sm focus:outline-none focus:ring-1 focus:ring-primary/25"
                />
            </form>
        </template>

        <div class="min-h-[70vh] space-y-6" @contextmenu="openContextMenu($event, null)">
            <!-- Breadcrumbs -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <nav class="flex items-center gap-1.5 text-sm font-medium">
                    <Link
                        :href="route('drive.index')"
                        :class="[
                            'inline-flex items-center gap-1 px-1.5 py-0.5 rounded transition-colors duration-150',
                            {
                                'bg-primary/10 text-primary ring-1 ring-primary/30': dragOverTargetUuid === '__root__',
                                'text-on-surface-variant hover:text-primary': dragOverTargetUuid !== '__root__',
                            },
                        ]"
                        @dragover.prevent="handleDragOverTarget($event, '__root__')"
                        @dragleave="handleDragLeaveTarget"
                        @drop.prevent="executeDropMove($event, null)"
                    >
                        <iconify-icon icon="mdi:home-outline" class="text-base"></iconify-icon>
                        {{
                            filter === 'shared'
                                ? t('nav.sharedWithMe')
                                : filter === 'recent'
                                  ? t('nav.recent')
                                  : t('drive.title')
                        }}
                    </Link>
                    <template v-for="crumb in breadcrumbs" :key="crumb.uuid">
                        <iconify-icon icon="mdi:chevron-right" class="text-on-surface-variant"></iconify-icon>
                        <Link
                            :href="route('drive.folder.show', crumb.uuid)"
                            :class="[
                                'inline-flex items-center gap-1.5 px-1.5 py-0.5 rounded transition-colors duration-150',
                                {
                                    'bg-primary/10 text-primary ring-1 ring-primary/30':
                                        dragOverTargetUuid === crumb.uuid,
                                    'text-on-surface hover:text-primary': dragOverTargetUuid !== crumb.uuid,
                                },
                            ]"
                            @dragover.prevent="handleDragOverTarget($event, crumb.uuid)"
                            @dragleave="handleDragLeaveTarget"
                            @drop.prevent="executeDropMove($event, crumb.uuid)"
                        >
                            <iconify-icon
                                :icon="crumb.icon || 'mdi:folder'"
                                class="text-base"
                                :style="{ color: crumb.color || '#0037B0' }"
                            ></iconify-icon>
                            {{ crumb.name }}
                        </Link>
                    </template>
                </nav>
                <PermissionBadge v-if="currentFolder" :permission="currentPermission" />
            </div>

            <!-- Pinned Folders (max 3) -->
            <section v-if="pinnedFolders.length" class="space-y-2.5">
                <div class="flex items-center justify-between">
                    <h2
                        class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant flex items-center gap-1.5"
                    >
                        <iconify-icon icon="mdi:pin" class="text-sm text-primary"></iconify-icon>
                        {{ t('drive.pinnedTitle') }}
                    </h2>
                    <span class="text-[11px] text-on-surface-variant">{{ t('drive.pinnedHint') }}</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                    <button
                        v-for="folder in pinnedFolders"
                        :key="folder.uuid"
                        type="button"
                        :class="[
                            'flex items-center gap-3.5 p-4 rounded-md bg-surface-container-lowest border transition text-left',
                            {
                                'bg-primary/10 border-primary/50 ring-1 ring-primary/30':
                                    dragOverTargetUuid === folder.uuid,
                                'border-outline-variant/45 hover:border-primary/50 hover:shadow-sm':
                                    dragOverTargetUuid !== folder.uuid,
                            },
                        ]"
                        @click="openItem(folder)"
                        @contextmenu="openContextMenu($event, folder)"
                        @dragover.prevent="handleDragOverTarget($event, folder.uuid)"
                        @dragleave="handleDragLeaveTarget"
                        @drop.prevent="executeDropMove($event, folder.uuid)"
                    >
                        <div
                            class="w-11 h-11 rounded flex items-center justify-center text-white shrink-0"
                            :style="{ backgroundColor: folder.color || '#0037B0' }"
                        >
                            <iconify-icon :icon="folder.icon || 'mdi:folder'" class="text-2xl"></iconify-icon>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="font-display font-semibold text-sm truncate text-on-surface">
                                {{ folder.name }}
                            </div>
                            <div class="text-[11px] text-on-surface-variant font-mono">
                                {{ formatDate(folder.updated_at, locale) }}
                            </div>
                        </div>
                        <iconify-icon icon="mdi:pin" class="text-primary/70 text-sm shrink-0"></iconify-icon>
                    </button>
                </div>
            </section>

            <!-- Unified Folders & Files (List or Grid) -->
            <section class="rounded-md bg-surface-container-lowest border border-outline-variant/45 overflow-hidden">
                <div class="px-4 py-2.5 border-b border-outline-variant/40 flex items-center justify-between gap-2">
                    <h2 class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">
                        {{ t('drive.itemsTitle') }}
                    </h2>
                    <div class="flex flex-wrap items-center gap-2">
                        <SelectionToolbar
                            :is-selection-mode="isSelectionMode"
                            :selected-count="selectedUuids.size"
                            :max-select="MAX_BATCH_SELECT"
                            :has-selectable-items="selectableItems.length > 0"
                            @enter-selection="enterSelectionMode"
                            @select-batch="selectBatch100"
                            @move-selected="openBatchMoveModal"
                            @cancel="cancelSelectionMode"
                        />
                        <span class="text-[11px] font-mono text-on-surface-variant">{{ items.length }} itens</span>
                        <ViewModeToggle />
                    </div>
                </div>

                <div v-if="!items.length" class="p-12 text-center space-y-3">
                    <iconify-icon icon="mdi:folder-open-outline" class="text-5xl text-outline-variant"></iconify-icon>
                    <h3 class="font-display font-semibold text-base">{{ t('drive.emptyTitle') }}</h3>
                    <p class="text-xs text-on-surface-variant">{{ t('drive.emptySubtitle') }}</p>
                </div>

                <DriveItemsGrid
                    v-else-if="driveViewMode === 'grid'"
                    :items="items"
                    :locale="locale"
                    :is-selection-mode="isSelectionMode"
                    :selected-uuids="selectedUuids"
                    :is-limit-reached="isLimitReached"
                    :drag-over-folder-uuid="dragOverTargetUuid"
                    @open="openItem"
                    @contextmenu="openContextMenu"
                    @toggle-select="toggleSelectItem"
                    @drag-start="handleDragStart"
                    @drag-over-folder="(e, folder) => handleDragOverTarget(e, folder.uuid)"
                    @drag-leave-folder="handleDragLeaveTarget"
                    @drop-on-folder="(e, folder) => executeDropMove(e, folder.uuid)"
                />

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr
                                class="border-b border-outline-variant/50 text-left text-[11px] uppercase tracking-wider text-on-surface-variant bg-surface-container-low/50"
                            >
                                <th class="px-5 py-2.5 font-semibold">{{ t('drive.name') }}</th>
                                <th class="px-4 py-2.5 font-semibold hidden md:table-cell">{{ t('drive.owner') }}</th>
                                <th class="px-4 py-2.5 font-semibold hidden sm:table-cell">{{ t('drive.size') }}</th>
                                <th class="px-4 py-2.5 font-semibold hidden lg:table-cell">{{ t('drive.updated') }}</th>
                                <th class="px-4 py-2.5 font-semibold text-right">{{ t('drive.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/40">
                            <tr
                                v-for="item in items"
                                :key="item.uuid"
                                :draggable="canEditItem(item)"
                                :class="[
                                    'transition cursor-pointer group',
                                    {
                                        'bg-primary/10 ring-1 ring-inset ring-primary/30':
                                            dragOverTargetUuid === item.uuid,
                                        'bg-primary/5':
                                            selectedUuids.has(item.uuid) && dragOverTargetUuid !== item.uuid,
                                        'hover:bg-surface-container-low/60':
                                            !selectedUuids.has(item.uuid) && dragOverTargetUuid !== item.uuid,
                                    },
                                ]"
                                @dblclick="openItem(item)"
                                @contextmenu="openContextMenu($event, item)"
                                @dragstart="handleDragStart($event, item)"
                                @dragover.prevent="item.type === 'folder' && handleDragOverTarget($event, item.uuid)"
                                @dragleave="item.type === 'folder' && handleDragLeaveTarget()"
                                @drop.prevent="item.type === 'folder' && executeDropMove($event, item.uuid)"
                            >
                                <td
                                    class="px-5 py-3"
                                    @click="isSelectionMode ? toggleSelectItem(item) : openItem(item)"
                                >
                                    <div class="flex items-center gap-3 min-w-0">
                                        <input
                                            v-if="isSelectionMode"
                                            type="checkbox"
                                            :checked="selectedUuids.has(item.uuid)"
                                            :disabled="
                                                !canEditItem(item) || (!selectedUuids.has(item.uuid) && isLimitReached)
                                            "
                                            class="rounded-sm border-outline-variant text-primary shrink-0 disabled:opacity-40"
                                            @click.stop="toggleSelectItem(item)"
                                        />
                                        <div
                                            v-if="item.type === 'folder'"
                                            class="w-9 h-9 rounded flex items-center justify-center text-white shrink-0"
                                            :style="{ backgroundColor: item.color || '#0037B0' }"
                                        >
                                            <iconify-icon
                                                :icon="item.icon || 'mdi:folder'"
                                                class="text-lg"
                                            ></iconify-icon>
                                        </div>
                                        <div
                                            v-else-if="item.type === 'symlink'"
                                            class="w-9 h-9 rounded flex items-center justify-center bg-secondary-container/60 text-on-secondary-container shrink-0"
                                        >
                                            <iconify-icon icon="mdi:link-variant" class="text-lg"></iconify-icon>
                                        </div>
                                        <div
                                            v-else
                                            class="w-9 h-9 rounded flex items-center justify-center bg-surface-container-low shrink-0"
                                        >
                                            <iconify-icon
                                                :icon="fileIcon(item.extension, item.mime_type).icon"
                                                class="text-2xl"
                                                :style="{ color: fileIcon(item.extension, item.mime_type).color }"
                                            ></iconify-icon>
                                        </div>

                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2" @click="openItem(item)">
                                                <span
                                                    class="font-medium text-on-surface hover:text-primary truncate text-left"
                                                >
                                                    {{ item.name }}
                                                </span>
                                                <span
                                                    v-if="item.type === 'symlink'"
                                                    class="px-1.5 py-0.5 rounded text-[10px] font-semibold"
                                                    :class="
                                                        item.target?.is_missing
                                                            ? 'bg-error-container text-on-error-container'
                                                            : 'bg-secondary-container/70 text-on-secondary-container'
                                                    "
                                                >
                                                    {{
                                                        item.target?.is_missing
                                                            ? t('drive.targetMissing')
                                                            : t('drive.symlinkBadge')
                                                    }}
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
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-on-surface-variant hidden md:table-cell">
                                    {{ item.owner_name || '—' }}
                                </td>
                                <td
                                    class="px-4 py-3 text-xs font-mono text-on-surface-variant tabular-nums hidden sm:table-cell"
                                >
                                    {{ item.type === 'file' ? formatBytes(item.size_bytes, locale) : '—' }}
                                </td>
                                <td
                                    class="px-4 py-3 text-xs font-mono text-on-surface-variant tabular-nums hidden lg:table-cell"
                                >
                                    {{ formatDate(item.updated_at, locale) }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <PermissionBadge
                                            v-if="item.permission !== 'owner'"
                                            :permission="item.permission"
                                        />
                                        <button
                                            type="button"
                                            class="p-1.5 rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface"
                                            @click="openContextMenu($event, item)"
                                        >
                                            <iconify-icon icon="mdi:dots-vertical" class="text-lg"></iconify-icon>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <!-- Modals & Context Menu -->
        <ContextMenu
            :visible="ctx.visible"
            :x="ctx.x"
            :y="ctx.y"
            :item="ctx.item"
            :area-permission="currentPermission"
            :is-selection-mode="isSelectionMode"
            :selected-count="selectedUuids.size"
            :max-select="MAX_BATCH_SELECT"
            :has-selectable-items="selectableItems.length > 0"
            :is-item-selected="Boolean(ctx.item && selectedUuids.has(ctx.item.uuid))"
            @close="ctx.visible = false"
            @action="handleContextAction"
        />

        <FolderModal
            :open="folderModalOpen"
            :editing-folder="editingFolder"
            @close="folderModalOpen = false"
            @submit="handleFolderSubmit"
        />

        <SymlinkModal :open="symlinkModalOpen" @close="symlinkModalOpen = false" @submit="handleSymlinkSubmit" />

        <MoveTreeModal
            :item="moveItem"
            :items="moveBatchItems"
            @close="
                moveItem = null;
                moveBatchItems = [];
            "
            @confirm="handleMoveConfirm"
        />

        <ShareModal :item="shareItem" :teams="teams" @close="shareItem = null" />

        <ConfirmDeleteModal :item="deleteItem" @close="deleteItem = null" @confirm="handleDeleteConfirm" />

        <FilePreviewModal
            :item="previewItem"
            :stream-url="previewItem ? route('drive.items.stream', previewItem.uuid) : ''"
            :download-url="previewItem ? route('drive.items.download', previewItem.uuid) : ''"
            :can-comment="Boolean(previewItem && ['commenter', 'editor', 'owner'].includes(previewItem.permission))"
            v-model:fullscreen="isPreviewFullscreen"
            v-model:comments-open="isCommentsOpen"
            @close="
                previewItem = null;
                isPreviewFullscreen = false;
                isCommentsOpen = false;
            "
            @share="
                (it) => {
                    previewItem = null;
                    isPreviewFullscreen = false;
                    isCommentsOpen = false;
                    shareItem = it;
                }
            "
        />
    </DriveLayout>
</template>
