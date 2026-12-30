<script setup lang="ts">
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import DriveLayout from '@/layouts/DriveLayout.vue';
import type { PageProps } from '@/types';
import { formatBytes, formatDate } from '@/utils/format';

interface TrashItem {
    id: number;
    uuid: string;
    name: string;
    type: string;
    extension: string | null;
    size_bytes: number;
    icon: string | null;
    color: string | null;
    deleted_at: string;
    days_remaining: number;
}

defineProps<{
    items: TrashItem[];
    retentionDays: number;
}>();

const page = usePage<PageProps>();
const { t } = useI18n();
const locale = computed(() => page.props.locale || 'pt-BR');
const isDemo = computed(() => Boolean(page.props.auth.user?.is_demo));

function restore(uuid: string) {
    router.post(route('drive.trash.restore', uuid));
}

function forceDelete(uuid: string, name: string) {
    if (confirm(`Excluir "${name}" permanentemente?`)) {
        router.delete(route('drive.trash.force', uuid));
    }
}

function emptyTrash() {
    if (confirm('Esvaziar toda a lixeira permanentemente?')) {
        router.delete(route('drive.trash.empty'));
    }
}
</script>

<template>
    <DriveLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="font-display text-2xl font-bold">{{ t('drive.trashTitle') }}</h1>
                    <p class="text-xs text-on-surface-variant">
                        {{ t('drive.trashSubtitle', { days: retentionDays }) }}
                    </p>
                </div>
                <button
                    v-if="items.length"
                    type="button"
                    :disabled="isDemo"
                    class="px-4 py-2 rounded-lg bg-error text-on-error text-xs font-semibold hover:opacity-90 transition disabled:opacity-50 disabled:cursor-not-allowed"
                    @click="emptyTrash"
                >
                    {{ t('drive.emptyTrash') }}
                </button>
            </div>

            <div class="rounded-2xl bg-surface-container-lowest border border-outline-variant/70 overflow-hidden">
                <div v-if="!items.length" class="p-12 text-center text-sm text-on-surface-variant">
                    <iconify-icon
                        icon="mdi:delete-empty-outline"
                        class="text-5xl text-outline-variant mb-2"
                    ></iconify-icon>
                    <p>A lixeira está vazia.</p>
                </div>

                <div v-else class="divide-y divide-outline-variant/40">
                    <div
                        v-for="item in items"
                        :key="item.uuid"
                        class="px-5 py-3.5 flex items-center justify-between gap-4"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <iconify-icon
                                :icon="item.type === 'folder' ? item.icon || 'mdi:folder' : 'mdi:file-outline'"
                                class="text-2xl text-on-surface-variant shrink-0"
                            ></iconify-icon>
                            <div class="min-w-0">
                                <div class="text-sm font-medium truncate">{{ item.name }}</div>
                                <div class="text-[11px] font-mono text-on-surface-variant tabular-nums">
                                    {{ formatDate(item.deleted_at, locale) }} •
                                    {{ formatBytes(item.size_bytes, locale) }} •
                                    <span class="text-tertiary">
                                        {{ t('drive.daysRemaining', { days: item.days_remaining }) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                type="button"
                                class="px-3 py-1.5 rounded-lg bg-surface-container-low hover:bg-surface-container text-xs font-semibold"
                                @click="restore(item.uuid)"
                            >
                                {{ t('drive.restore') }}
                            </button>
                            <button
                                type="button"
                                :disabled="isDemo"
                                class="px-3 py-1.5 rounded-lg text-error hover:bg-error-container/50 text-xs font-semibold disabled:opacity-40 disabled:cursor-not-allowed"
                                @click="forceDelete(item.uuid, item.name)"
                            >
                                {{ t('drive.deleteForever') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </DriveLayout>
</template>
