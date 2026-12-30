<script setup lang="ts">
import { computed, ref } from 'vue';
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
import FilePreviewModal from '@/components/previews/FilePreviewModal.vue';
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
const locale = computed(() => page.props.locale || 'pt-BR');

const searchQuery = ref(props.search || '');
const fileInput = ref<HTMLInputElement | null>(null);

const folderModalOpen = ref(false);
const editingFolder = ref<DriveItem | null>(null);
const symlinkModalOpen = ref(false);
const moveItem = ref<DriveItem | null>(null);
const shareItem = ref<DriveItem | null>(null);
const deleteItem = ref<DriveItem | null>(null);
const previewItem = ref<DriveItem | null>(null);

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
    }
}
</script>

<template>
    <DriveLayout>
        <template #sidebar-actions>
            <input ref="fileInput" type="file" multiple :accept="acceptAttr" class="hidden" @change="handleFileUpload" />
            <div v-if="canWriteHere" class="flex flex-col gap-2">
                <button
                    type="button"
                    class="flex items-center justify-center gap-2 w-full py-2.5 px-4 rounded-xl bg-primary text-on-primary text-sm font-semibold shadow-sm hover:bg-primary-container transition"
                    @click="openFilePicker"
                >
                    <iconify-icon icon="mdi:upload" class="text-lg"></iconify-icon>
                    {{ t('drive.upload') }}
                </button>
                <div class="grid grid-cols-2 gap-1.5">
                    <button
                        type="button"
                        class="flex items-center justify-center gap-1 py-1.5 px-2 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs font-semibold hover:bg-surface-container transition"
                        @click="openNewFolder"
                    >
                        <iconify-icon icon="mdi:folder-plus-outline" class="text-sm text-primary"></iconify-icon>
                        Pasta
                    </button>
                    <button
                        type="button"
                        class="flex items-center justify-center gap-1 py-1.5 px-2 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs font-semibold hover:bg-surface-container transition"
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
                    class="w-full pl-9 pr-3 py-2 rounded-lg border border-outline-variant bg-surface text-sm focus:outline-none focus:ring-2 focus:ring-primary/30"
                />
            </form>
        </template>

        <div class="min-h-[70vh] space-y-6" @contextmenu="openContextMenu($event, null)">
            <!-- Breadcrumbs -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <nav class="flex items-center gap-1.5 text-sm font-medium">
                    <Link
                        :href="route('drive.index')"
                        class="inline-flex items-center gap-1 text-on-surface-variant hover:text-primary transition"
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
                            class="inline-flex items-center gap-1.5 text-on-surface hover:text-primary transition"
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
                        class="flex items-center gap-3.5 p-4 rounded-xl bg-surface-container-lowest border border-outline-variant/70 hover:border-primary/50 hover:shadow-sm transition text-left"
                        @click="openItem(folder)"
                        @contextmenu="openContextMenu($event, folder)"
                    >
                        <div
                            class="w-11 h-11 rounded-lg flex items-center justify-center text-white shrink-0"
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

            <!-- Unified Folders & Files Table -->
            <section class="rounded-2xl bg-surface-container-lowest border border-outline-variant/70 overflow-hidden">
                <div class="px-5 py-3 border-b border-outline-variant/50 flex items-center justify-between">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                        {{ t('drive.itemsTitle') }}
                    </h2>
                    <span class="text-[11px] font-mono text-on-surface-variant">{{ items.length }} itens</span>
                </div>

                <div v-if="!items.length" class="p-12 text-center space-y-3">
                    <iconify-icon icon="mdi:folder-open-outline" class="text-5xl text-outline-variant"></iconify-icon>
                    <h3 class="font-display font-semibold text-base">{{ t('drive.emptyTitle') }}</h3>
                    <p class="text-xs text-on-surface-variant">{{ t('drive.emptySubtitle') }}</p>
                </div>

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
                                class="hover:bg-surface-container-low/60 transition cursor-pointer group"
                                @dblclick="openItem(item)"
                                @contextmenu="openContextMenu($event, item)"
                            >
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div
                                            v-if="item.type === 'folder'"
                                            class="w-9 h-9 rounded-lg flex items-center justify-center text-white shrink-0"
                                            :style="{ backgroundColor: item.color || '#0037B0' }"
                                        >
                                            <iconify-icon
                                                :icon="item.icon || 'mdi:folder'"
                                                class="text-lg"
                                            ></iconify-icon>
                                        </div>
                                        <div
                                            v-else-if="item.type === 'symlink'"
                                            class="w-9 h-9 rounded-lg flex items-center justify-center bg-secondary-container/60 text-on-secondary-container shrink-0"
                                        >
                                            <iconify-icon icon="mdi:link-variant" class="text-lg"></iconify-icon>
                                        </div>
                                        <div
                                            v-else
                                            class="w-9 h-9 rounded-lg flex items-center justify-center bg-surface-container-low shrink-0"
                                        >
                                            <iconify-icon
                                                :icon="fileIcon(item.extension, item.mime_type).icon"
                                                class="text-2xl"
                                                :style="{ color: fileIcon(item.extension, item.mime_type).color }"
                                            ></iconify-icon>
                                        </div>

                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <button
                                                    type="button"
                                                    class="font-medium text-on-surface hover:text-primary truncate text-left"
                                                    @click="openItem(item)"
                                                >
                                                    {{ item.name }}
                                                </button>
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
                                            class="p-1.5 rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface"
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

        <MoveTreeModal :item="moveItem" @close="moveItem = null" @confirm="handleMoveConfirm" />

        <ShareModal :item="shareItem" :teams="teams" @close="shareItem = null" />

        <ConfirmDeleteModal :item="deleteItem" @close="deleteItem = null" @confirm="handleDeleteConfirm" />

        <FilePreviewModal
            :item="previewItem"
            :stream-url="previewItem ? route('drive.items.stream', previewItem.uuid) : ''"
            :download-url="previewItem ? route('drive.items.download', previewItem.uuid) : ''"
            :can-comment="Boolean(previewItem && ['commenter', 'editor', 'owner'].includes(previewItem.permission))"
            @close="previewItem = null"
            @share="
                (it) => {
                    previewItem = null;
                    shareItem = it;
                }
            "
        />
    </DriveLayout>
</template>
