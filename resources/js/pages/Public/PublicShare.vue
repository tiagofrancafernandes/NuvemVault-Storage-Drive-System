<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import PublicLayout from '@/layouts/PublicLayout.vue';
import PermissionBadge from '@/components/common/PermissionBadge.vue';
import FilePreviewModal from '@/components/previews/FilePreviewModal.vue';
import { readPreviewParams, syncPreviewUrl } from '@/composables/usePreviewUrl';
import type { DriveComment, DriveItem, PageProps } from '@/types';
import { fileIcon, formatBytes } from '@/utils/format';

const props = defineProps<{
    token: string;
    share: {
        permission: string;
        effective_permission: string;
        expires_at: string | null;
        requires_login_to_comment: boolean;
    };
    item: DriveItem;
    children: DriveItem[];
    comments: DriveComment[];
}>();

const page = usePage<PageProps>();
const { t } = useI18n();
const locale = computed(() => page.props.locale || 'pt-BR');
const previewItem = ref<DriveItem | null>(null);
const isPreviewFullscreen = ref(false);

onMounted(() => {
    const { previewUuid, isFullscreen } = readPreviewParams();
    if (!previewUuid) {
        return;
    }

    if (props.item.uuid === previewUuid && props.item.type === 'file') {
        previewItem.value = props.item;
        isPreviewFullscreen.value = isFullscreen;
        return;
    }

    const found = props.children.find((it) => it.uuid === previewUuid && it.type === 'file');
    if (found) {
        previewItem.value = found;
        isPreviewFullscreen.value = isFullscreen;
    }
});

watch([previewItem, isPreviewFullscreen], ([item, full]) => {
    syncPreviewUrl(item?.uuid ?? null, Boolean(item && full));
});

const commentForm = useForm({
    body: '',
    guest_name: '',
    guest_email: '',
});

function submitComment() {
    commentForm.post(route('share.comments.store', props.token), {
        onSuccess: () => commentForm.reset('body'),
    });
}
</script>

<template>
    <PublicLayout>
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-10 space-y-6">
            <div
                class="rounded-md bg-surface-container-lowest border border-outline-variant/45 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
            >
                <div class="flex items-center gap-4 min-w-0">
                    <div
                        class="w-12 h-12 rounded-md flex items-center justify-center text-white shrink-0"
                        :style="{
                            backgroundColor:
                                item.color ||
                                (item.type === 'folder' ? '#0037B0' : fileIcon(item.extension, item.mime_type).color),
                        }"
                    >
                        <iconify-icon
                            :icon="
                                item.type === 'folder'
                                    ? item.icon || 'mdi:folder'
                                    : fileIcon(item.extension, item.mime_type).icon
                            "
                            class="text-2xl"
                        ></iconify-icon>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h1 class="font-display text-xl font-bold truncate">{{ item.name }}</h1>
                            <PermissionBadge :permission="share.effective_permission" />
                        </div>
                        <p class="text-xs text-on-surface-variant">
                            {{ t('share.sharedBy', { name: item.owner_name || 'NuvemVault' }) }}
                            <span v-if="item.type === 'file'">• {{ formatBytes(item.size_bytes, locale) }}</span>
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button
                        v-if="item.type === 'file'"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-surface-container-low hover:bg-surface-container text-xs font-semibold transition"
                        @click="previewItem = item"
                    >
                        <iconify-icon icon="mdi:eye-outline" class="text-base"></iconify-icon>
                        {{ t('drive.preview') }}
                    </button>
                    <a
                        v-if="item.type === 'file'"
                        :href="route('share.download', { token })"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded bg-primary text-on-primary text-xs font-semibold hover:bg-primary-container transition"
                    >
                        <iconify-icon icon="mdi:download" class="text-base"></iconify-icon>
                        {{ t('drive.download') }}
                    </a>
                    <Link
                        :href="route('report.create', { token, item: item.uuid })"
                        class="p-2 rounded text-on-surface-variant hover:text-error hover:bg-error-container/40 transition"
                        :title="t('nav.report')"
                    >
                        <iconify-icon icon="mdi:flag-outline" class="text-lg"></iconify-icon>
                    </Link>
                </div>
            </div>

            <!-- Folder Children -->
            <div
                v-if="item.type === 'folder'"
                class="rounded-md bg-surface-container-lowest border border-outline-variant/45 overflow-hidden"
            >
                <div class="divide-y divide-outline-variant/40">
                    <div
                        v-for="child in children"
                        :key="child.uuid"
                        class="px-5 py-3 flex items-center justify-between gap-4 hover:bg-surface-container-low/60 transition"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <iconify-icon
                                :icon="
                                    child.type === 'folder'
                                        ? child.icon || 'mdi:folder'
                                        : fileIcon(child.extension, child.mime_type).icon
                                "
                                class="text-xl shrink-0"
                                :style="{ color: child.color || fileIcon(child.extension, child.mime_type).color }"
                            ></iconify-icon>
                            <span class="text-sm font-medium truncate">{{ child.name }}</span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span
                                v-if="child.type === 'file'"
                                class="text-xs font-mono text-on-surface-variant tabular-nums"
                            >
                                {{ formatBytes(child.size_bytes, locale) }}
                            </span>
                            <button
                                v-if="child.type === 'file'"
                                type="button"
                                class="px-2.5 py-1 rounded-md bg-surface-container-low hover:bg-surface-container text-xs font-semibold"
                                @click="previewItem = child"
                            >
                                {{ t('drive.preview') }}
                            </button>
                            <a
                                v-if="child.type === 'file'"
                                :href="route('share.download', { token, item: child.uuid })"
                                class="px-2.5 py-1 rounded-md bg-primary text-on-primary text-xs font-semibold"
                            >
                                {{ t('drive.download') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Comments section if permitted -->
            <div
                v-if="['commenter', 'editor'].includes(share.permission)"
                class="rounded-md bg-surface-container-lowest border border-outline-variant/45 p-6 space-y-4"
            >
                <h2 class="font-display font-semibold text-base">{{ t('drive.comments') }}</h2>

                <div class="space-y-2.5">
                    <div v-for="c in comments" :key="c.id" class="p-3 rounded bg-surface-container-low">
                        <div class="text-xs font-semibold">{{ c.author_name }}</div>
                        <p class="text-xs text-on-surface-variant mt-0.5">{{ c.body }}</p>
                    </div>
                </div>

                <form class="space-y-3" @submit.prevent="submitComment">
                    <div v-if="share.requires_login_to_comment" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input
                            v-model="commentForm.guest_name"
                            type="text"
                            required
                            placeholder="Seu nome"
                            class="rounded border border-outline-variant/50 bg-surface px-3 py-2 text-xs"
                        />
                        <input
                            v-model="commentForm.guest_email"
                            type="email"
                            placeholder="Seu e-mail (opcional)"
                            class="rounded border border-outline-variant/50 bg-surface px-3 py-2 text-xs"
                        />
                    </div>
                    <textarea
                        v-model="commentForm.body"
                        rows="2"
                        required
                        :placeholder="t('drive.addComment')"
                        class="w-full rounded border border-outline-variant/50 bg-surface px-3 py-2 text-xs"
                    ></textarea>
                    <button
                        type="submit"
                        :disabled="commentForm.processing"
                        class="px-4 py-2 rounded bg-primary text-on-primary text-xs font-semibold"
                    >
                        {{ t('drive.send') }}
                    </button>
                </form>
            </div>
        </div>

        <FilePreviewModal
            :item="previewItem"
            :stream-url="previewItem ? route('share.stream', { token, item: previewItem.uuid }) : ''"
            :download-url="previewItem ? route('share.download', { token, item: previewItem.uuid }) : ''"
            :can-comment="false"
            v-model:fullscreen="isPreviewFullscreen"
            @close="
                previewItem = null;
                isPreviewFullscreen = false;
            "
        />
    </PublicLayout>
</template>
