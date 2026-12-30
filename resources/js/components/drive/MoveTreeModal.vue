<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import type { DriveItem } from '@/types';

interface FolderNode {
    id: number;
    uuid: string;
    parent_id: number | null;
    name: string;
    icon: string | null;
    color: string | null;
    depth: number;
}

const props = withDefaults(
    defineProps<{
        item?: DriveItem | null;
        items?: DriveItem[];
    }>(),
    {
        item: null,
        items: () => [],
    }
);

const emit = defineEmits<{
    close: [];
    confirm: [destinationUuid: string | null];
}>();

const { t } = useI18n();
const rawFolders = ref<Array<Omit<FolderNode, 'depth'>>>([]);
const selectedUuid = ref<string | null>(null);
const loading = ref(false);

const activeItems = computed<DriveItem[]>(() => {
    if (props.items.length > 0) {
        return props.items;
    }

    return props.item ? [props.item] : [];
});

const isOpen = computed(() => activeItems.value.length > 0);

const modalTitle = computed(() => {
    if (activeItems.value.length > 1) {
        return `${t('drive.move')}: ${activeItems.value.length} itens`;
    }

    return `${t('drive.move')}: ${activeItems.value[0]?.name ?? ''}`;
});

const treeNodes = computed<FolderNode[]>(() => {
    const result: FolderNode[] = [];
    const byParent = new Map<number | null, Array<Omit<FolderNode, 'depth'>>>();

    for (const f of rawFolders.value) {
        const key = f.parent_id ?? null;
        if (!byParent.has(key)) {
            byParent.set(key, []);
        }
        byParent.get(key)!.push(f);
    }

    function walk(parentId: number | null, depth: number) {
        const list = byParent.get(parentId) || [];
        for (const node of list) {
            result.push({ ...node, depth });
            walk(node.id, depth + 1);
        }
    }

    walk(null, 0);

    return result;
});

watch(activeItems, async (list) => {
    if (list.length === 0) {
        return;
    }

    selectedUuid.value = null;
    loading.value = true;

    try {
        const excludeUuids = list.filter((it) => it.type === 'folder').map((it) => it.uuid);
        const res = await axios.get(route('drive.folders.tree'), {
            params: excludeUuids.length ? { exclude: excludeUuids } : undefined,
        });
        rawFolders.value = res.data.folders || [];
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
        <div
            class="w-full max-w-md rounded-md bg-surface-container-lowest border border-outline-variant/50 p-6 shadow-xl space-y-4"
        >
            <div class="flex items-center justify-between">
                <h3 class="font-display font-semibold text-base truncate">{{ modalTitle }}</h3>
                <button type="button" class="text-on-surface-variant hover:text-on-surface" @click="emit('close')">
                    <iconify-icon icon="mdi:close" class="text-xl"></iconify-icon>
                </button>
            </div>

            <p class="text-xs text-on-surface-variant">{{ t('drive.selectDestination') }}</p>

            <div class="max-h-72 overflow-y-auto rounded border border-outline-variant/45 bg-surface p-2 space-y-1">
                <div v-if="loading" class="p-6 text-center text-xs text-on-surface-variant">
                    {{ t('common.loading') }}
                </div>
                <template v-else>
                    <button
                        type="button"
                        :class="[
                            'w-full flex items-center gap-2 px-3 py-2 rounded text-left text-xs font-semibold transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                            {
                                'bg-primary text-on-primary': selectedUuid === null,
                                'hover:bg-surface-container-low text-on-surface': selectedUuid !== null,
                            },
                        ]"
                        @click="selectedUuid = null"
                    >
                        <iconify-icon icon="mdi:home-outline" class="text-base"></iconify-icon>
                        {{ t('drive.driveRoot') }}
                    </button>

                    <button
                        v-for="node in treeNodes"
                        :key="node.uuid"
                        type="button"
                        :class="[
                            'w-full flex items-center gap-2 py-2 pr-3 rounded text-left text-xs font-medium transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                            {
                                'bg-primary text-on-primary': selectedUuid === node.uuid,
                                'hover:bg-surface-container-low text-on-surface': selectedUuid !== node.uuid,
                            },
                        ]"
                        :style="{ paddingLeft: `${16 + node.depth * 18}px` }"
                        @click="selectedUuid = node.uuid"
                    >
                        <iconify-icon
                            :icon="node.icon || 'mdi:folder'"
                            class="text-base shrink-0"
                            :style="{ color: selectedUuid === node.uuid ? 'currentColor' : node.color || '#0037B0' }"
                        ></iconify-icon>
                        <span class="truncate">{{ node.name }}</span>
                    </button>
                </template>
            </div>

            <div class="flex justify-end gap-2">
                <button
                    type="button"
                    class="px-4 py-2 rounded text-xs font-semibold text-on-surface-variant hover:bg-surface-container-low"
                    @click="emit('close')"
                >
                    {{ t('drive.cancel') }}
                </button>
                <button
                    type="button"
                    class="px-4 py-2 rounded bg-primary text-on-primary text-xs font-semibold hover:bg-primary-container"
                    @click="emit('confirm', selectedUuid)"
                >
                    {{ t('drive.moveHere') }}
                </button>
            </div>
        </div>
    </div>
</template>
