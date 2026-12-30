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

const props = defineProps<{
    item: DriveItem | null;
}>();

const emit = defineEmits<{
    close: [];
    confirm: [destinationUuid: string | null];
}>();

const { t } = useI18n();
const rawFolders = ref<Array<Omit<FolderNode, 'depth'>>>([]);
const selectedUuid = ref<string | null>(null);
const loading = ref(false);

const treeNodes = computed<FolderNode[]>(() => {
    const result: FolderNode[] = [];
    const byParent = new Map<number | null, Array<Omit<FolderNode, 'depth'>>>();

    for (const f of rawFolders.value) {
        const key = f.parent_id ?? null;
        if (!byParent.has(key)) byParent.set(key, []);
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

watch(
    () => props.item,
    async (val) => {
        if (!val) return;
        selectedUuid.value = null;
        loading.value = true;
        try {
            const res = await axios.get(route('drive.folders.tree'), {
                params: { exclude: val.type === 'folder' ? val.uuid : undefined },
            });
            rawFolders.value = res.data.folders || [];
        } finally {
            loading.value = false;
        }
    }
);
</script>

<template>
    <div v-if="item" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
        <div
            class="w-full max-w-md rounded-2xl bg-surface-container-lowest border border-outline-variant p-6 shadow-xl space-y-4"
        >
            <div class="flex items-center justify-between">
                <h3 class="font-display font-semibold text-lg truncate">{{ t('drive.move') }}: {{ item.name }}</h3>
                <button type="button" class="text-on-surface-variant hover:text-on-surface" @click="emit('close')">
                    <iconify-icon icon="mdi:close" class="text-xl"></iconify-icon>
                </button>
            </div>

            <p class="text-xs text-on-surface-variant">{{ t('drive.selectDestination') }}</p>

            <div class="max-h-72 overflow-y-auto rounded-xl border border-outline-variant/70 bg-surface p-2 space-y-1">
                <div v-if="loading" class="p-6 text-center text-xs text-on-surface-variant">
                    {{ t('common.loading') }}
                </div>
                <template v-else>
                    <button
                        type="button"
                        class="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-left text-xs font-semibold transition"
                        :class="
                            selectedUuid === null
                                ? 'bg-primary text-on-primary'
                                : 'hover:bg-surface-container-low text-on-surface'
                        "
                        @click="selectedUuid = null"
                    >
                        <iconify-icon icon="mdi:home-outline" class="text-base"></iconify-icon>
                        {{ t('drive.driveRoot') }}
                    </button>

                    <button
                        v-for="node in treeNodes"
                        :key="node.uuid"
                        type="button"
                        class="w-full flex items-center gap-2 py-2 pr-3 rounded-lg text-left text-xs font-medium transition"
                        :class="
                            selectedUuid === node.uuid
                                ? 'bg-primary text-on-primary'
                                : 'hover:bg-surface-container-low text-on-surface'
                        "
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
                    class="px-4 py-2 rounded-lg text-xs font-semibold text-on-surface-variant hover:bg-surface-container-low"
                    @click="emit('close')"
                >
                    {{ t('drive.cancel') }}
                </button>
                <button
                    type="button"
                    class="px-4 py-2 rounded-lg bg-primary text-on-primary text-xs font-semibold hover:bg-primary-container"
                    @click="emit('confirm', selectedUuid)"
                >
                    {{ t('drive.moveHere') }}
                </button>
            </div>
        </div>
    </div>
</template>
