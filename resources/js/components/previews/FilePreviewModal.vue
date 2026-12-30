<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import type { DriveComment, DriveItem } from '@/types';
import { formatBytes, previewKind } from '@/utils/format';
import DocxPreview from './DocxPreview.vue';
import XlsxPreview from './XlsxPreview.vue';
import PdfPreview from './PdfPreview.vue';
import PptxPreview from './PptxPreview.vue';
import MediaPreview from './MediaPreview.vue';
import CommentsDrawer from './CommentsDrawer.vue';
import { useUiPreferences, type CommentSort } from '@/composables/useUiPreferences';

const props = withDefaults(
    defineProps<{
        item: DriveItem | null;
        streamUrl: string;
        downloadUrl: string;
        canComment?: boolean;
        fullscreen?: boolean;
        commentsOpen?: boolean;
    }>(),
    {
        canComment: false,
        fullscreen: false,
        commentsOpen: false,
    }
);

const emit = defineEmits<{
    close: [];
    share: [item: DriveItem];
    'update:fullscreen': [value: boolean];
    'update:commentsOpen': [value: boolean];
}>();

const { t, locale } = useI18n();
const { commentSort } = useUiPreferences();
const comments = ref<DriveComment[]>([]);
const sending = ref(false);
const loadedComments = ref(false);
const hasMoreComments = ref(false);
const loadingMoreComments = ref(false);
const commentsOffset = ref(0);
const COMMENTS_LIMIT = 10;

const hasComments = computed(() => {
    if (loadedComments.value) {
        return comments.value.length > 0;
    }

    return (props.item?.comments_count ?? 0) > 0;
});

const kind = computed(() => {
    if (!props.item) {
        return 'unsupported';
    }

    const target = props.item.type === 'symlink' && props.item.target ? props.item.target : props.item;

    return previewKind(target.extension, target.mime_type);
});

async function loadComments(sort: CommentSort = commentSort.value) {
    if (!props.item || !props.canComment) {
        return;
    }

    commentsOffset.value = 0;

    try {
        const res = await axios.get(route('drive.items.comments.index', props.item.uuid), {
            params: { sort, limit: COMMENTS_LIMIT, offset: 0 },
        });
        comments.value = res.data.comments || [];
        hasMoreComments.value = Boolean(res.data.has_more);
        commentsOffset.value = comments.value.length;
        loadedComments.value = true;
    } catch {
        comments.value = [];
        hasMoreComments.value = false;
    }
}

async function loadMoreComments() {
    if (!props.item || !props.canComment || !hasMoreComments.value || loadingMoreComments.value) {
        return;
    }

    loadingMoreComments.value = true;

    try {
        const res = await axios.get(route('drive.items.comments.index', props.item.uuid), {
            params: { sort: commentSort.value, limit: COMMENTS_LIMIT, offset: commentsOffset.value },
        });
        const batch: DriveComment[] = res.data.comments || [];

        if (commentSort.value === 'latest') {
            comments.value = [...batch, ...comments.value];
        } else {
            comments.value = [...comments.value, ...batch];
        }

        commentsOffset.value += batch.length;
        hasMoreComments.value = Boolean(res.data.has_more);
    } finally {
        loadingMoreComments.value = false;
    }
}

async function editComment(payload: { id: number; body: string }) {
    if (!props.item) {
        return;
    }

    const res = await axios.patch(route('drive.items.comments.update', [props.item.uuid, payload.id]), {
        body: payload.body,
    });
    const idx = comments.value.findIndex((c) => c.id === payload.id);
    if (idx !== -1) {
        comments.value[idx] = res.data.comment;
    }
}

async function deleteComment(commentId: number) {
    if (!props.item) {
        return;
    }

    await axios.delete(route('drive.items.comments.destroy', [props.item.uuid, commentId]));
    comments.value = comments.value.filter((c) => c.id !== commentId);
}

async function toggleHiddenComment(commentId: number) {
    if (!props.item) {
        return;
    }

    const res = await axios.patch(route('drive.items.comments.visibility', [props.item.uuid, commentId]));
    const idx = comments.value.findIndex((c) => c.id === commentId);
    if (idx !== -1) {
        comments.value[idx] = res.data.comment;
    }
}

async function submitComment(body: string) {
    if (!props.item || !body.trim()) {
        return;
    }

    sending.value = true;

    try {
        const res = await axios.post(route('drive.items.comments.store', props.item.uuid), {
            body: body.trim(),
        });

        if (commentSort.value === 'latest' || !hasMoreComments.value) {
            comments.value.push(res.data.comment);
            commentsOffset.value++;
        }
    } finally {
        sending.value = false;
    }
}

function toggleFullscreen() {
    emit('update:fullscreen', !props.fullscreen);
}

function handleBackdropClick() {
    if (props.fullscreen) {
        return;
    }

    emit('close');
}

function isEditableTarget(target: EventTarget | null): boolean {
    if (!(target instanceof HTMLElement)) {
        return false;
    }

    if (target.isContentEditable) {
        return true;
    }

    const editableTags = ['INPUT', 'TEXTAREA', 'SELECT'];

    return editableTags.includes(target.tagName);
}

function handleKeydown(event: KeyboardEvent) {
    if (!props.item) {
        return;
    }

    if (event.key === 'Escape') {
        event.preventDefault();

        if (props.fullscreen) {
            emit('update:fullscreen', false);
            return;
        }

        emit('close');
        return;
    }

    if (event.key.toLowerCase() !== 'f') {
        return;
    }

    if (event.ctrlKey || event.metaKey || event.altKey) {
        return;
    }

    if (isEditableTarget(event.target)) {
        return;
    }

    event.preventDefault();
    toggleFullscreen();
}

watch(
    () => [props.item, props.commentsOpen] as const,
    ([val, isOpen]) => {
        if (!val) {
            comments.value = [];
            loadedComments.value = false;
            return;
        }

        if (isOpen) {
            loadComments();
        }
    },
    { immediate: true }
);

function toggleComments() {
    const next = !props.commentsOpen;
    emit('update:commentsOpen', next);

    if (next) {
        loadComments();
    }
}

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <div
        v-if="item"
        :class="[
            'fixed inset-0 z-50 flex items-center justify-center bg-black/65 backdrop-blur-sm transition-all duration-150',
            {
                'p-0': fullscreen,
                'p-3 sm:p-6': !fullscreen,
            },
        ]"
        @click="handleBackdropClick"
    >
        <div
            :class="[
                'flex flex-col bg-surface-container-lowest overflow-hidden transition-all duration-150',
                {
                    'w-screen h-screen rounded-none border-0': fullscreen,
                    'w-full max-w-6xl h-[86vh] rounded-md border border-outline-variant/50 shadow-2xl': !fullscreen,
                },
            ]"
            @click.stop
        >
            <!-- Top Bar -->
            <div
                class="h-12 px-4 bg-surface-container-lowest border-b border-outline-variant/45 flex items-center justify-between gap-4 shrink-0"
            >
                <div class="min-w-0 flex items-center gap-2.5">
                    <iconify-icon icon="mdi:file-eye-outline" class="text-lg text-primary shrink-0"></iconify-icon>
                    <div class="min-w-0">
                        <div class="font-display font-semibold text-xs sm:text-sm truncate">{{ item.name }}</div>
                        <div class="text-[10px] font-mono text-on-surface-variant tabular-nums">
                            {{ formatBytes(item.size_bytes, locale) }} •
                            {{ item.extension?.toUpperCase() || item.mime_type }}
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 shrink-0">
                    <button
                        v-if="canComment"
                        type="button"
                        :class="[
                            'relative inline-flex items-center gap-1.5 h-8 px-2.5 rounded text-xs font-semibold border transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                            {
                                'bg-primary/10 text-primary border-primary/40': commentsOpen,
                                'border-outline-variant/50 hover:bg-surface-container-low': !commentsOpen,
                            },
                        ]"
                        @click="toggleComments"
                    >
                        <iconify-icon icon="mdi:comment-text-outline" class="text-sm"></iconify-icon>
                        <span class="hidden sm:inline">{{ t('drive.comments') }}</span>
                        <span
                            v-if="hasComments"
                            class="w-1.5 h-1.5 rounded-full bg-primary shrink-0"
                            aria-hidden="true"
                        ></span>
                    </button>

                    <button
                        v-if="item.permission === 'owner'"
                        type="button"
                        class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded text-xs font-semibold bg-surface-container-low hover:bg-surface-container transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25"
                        @click="emit('share', item)"
                    >
                        <iconify-icon icon="mdi:share-variant-outline" class="text-sm"></iconify-icon>
                        <span class="hidden sm:inline">{{ t('drive.share') }}</span>
                    </button>

                    <a
                        :href="downloadUrl"
                        class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded text-xs font-semibold bg-primary text-on-primary hover:bg-primary-container transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25"
                    >
                        <iconify-icon icon="mdi:download" class="text-sm"></iconify-icon>
                        <span class="hidden sm:inline">{{ t('drive.download') }}</span>
                    </a>

                    <button
                        type="button"
                        class="w-8 h-8 rounded inline-flex items-center justify-center hover:bg-surface-container text-on-surface-variant hover:text-on-surface transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25"
                        :title="fullscreen ? 'Sair da tela cheia (F / Esc)' : 'Tela cheia (F)'"
                        @click="toggleFullscreen"
                    >
                        <iconify-icon
                            :icon="fullscreen ? 'mdi:fullscreen-exit' : 'mdi:fullscreen'"
                            class="text-lg"
                        ></iconify-icon>
                    </button>

                    <button
                        type="button"
                        class="w-8 h-8 rounded inline-flex items-center justify-center hover:bg-surface-container text-on-surface-variant hover:text-on-surface transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25"
                        :title="t('common.close') + ' (Esc)'"
                        @click="emit('close')"
                    >
                        <iconify-icon icon="mdi:close" class="text-lg"></iconify-icon>
                    </button>
                </div>
            </div>

            <!-- Body -->
            <div class="flex-1 min-h-0 flex">
                <div class="flex-1 min-w-0 h-full overflow-hidden">
                    <PdfPreview v-if="kind === 'pdf'" :url="streamUrl" />
                    <DocxPreview v-else-if="kind === 'docx'" :url="streamUrl" />
                    <XlsxPreview v-else-if="kind === 'xlsx'" :url="streamUrl" />
                    <PptxPreview v-else-if="kind === 'pptx'" :url="streamUrl" />
                    <MediaPreview
                        v-else-if="kind === 'image' || kind === 'video'"
                        :url="streamUrl"
                        :kind="kind"
                        :name="item.name"
                    />
                    <div
                        v-else
                        class="w-full h-full flex flex-col items-center justify-center bg-surface-container-low text-on-surface-variant gap-3 p-8"
                    >
                        <iconify-icon icon="mdi:file-outline" class="text-5xl"></iconify-icon>
                        <p class="text-sm font-medium">Preview não disponível para este formato.</p>
                        <a
                            :href="downloadUrl"
                            class="px-4 py-2 rounded bg-primary text-on-primary text-xs font-semibold"
                        >
                            {{ t('drive.download') }}
                        </a>
                    </div>
                </div>

                <!-- Side Comments Drawer -->
                <CommentsDrawer
                    v-if="commentsOpen && canComment"
                    :comments="comments"
                    :sending="sending"
                    :has-more="hasMoreComments"
                    :loading-more="loadingMoreComments"
                    @close="emit('update:commentsOpen', false)"
                    @submit="submitComment"
                    @edit="editComment"
                    @delete="deleteComment"
                    @toggle-hidden="toggleHiddenComment"
                    @load-more="loadMoreComments"
                    @change-sort="(s) => loadComments(s)"
                />
            </div>
        </div>
    </div>
</template>
