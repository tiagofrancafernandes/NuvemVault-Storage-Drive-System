<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import type { DriveComment, DriveItem } from '@/types';
import { formatBytes, previewKind } from '@/utils/format';
import DocxPreview from './DocxPreview.vue';
import XlsxPreview from './XlsxPreview.vue';
import PdfPreview from './PdfPreview.vue';
import PptxPreview from './PptxPreview.vue';
import MediaPreview from './MediaPreview.vue';

const props = defineProps<{
    item: DriveItem | null;
    streamUrl: string;
    downloadUrl: string;
    canComment?: boolean;
}>();

const emit = defineEmits<{
    close: [];
    share: [item: DriveItem];
}>();

const { t, locale } = useI18n();
const comments = ref<DriveComment[]>([]);
const newComment = ref('');
const showComments = ref(false);
const sending = ref(false);

const kind = computed(() => {
    if (!props.item) return 'unsupported';
    const target = props.item.type === 'symlink' && props.item.target ? props.item.target : props.item;
    return previewKind(target.extension, target.mime_type);
});

async function loadComments() {
    if (!props.item || !props.canComment) return;
    try {
        const res = await axios.get(route('drive.items.comments.index', props.item.uuid));
        comments.value = res.data.comments || [];
    } catch {
        comments.value = [];
    }
}

async function submitComment() {
    if (!props.item || !newComment.value.trim()) return;
    sending.value = true;
    try {
        const res = await axios.post(route('drive.items.comments.store', props.item.uuid), {
            body: newComment.value.trim(),
        });
        comments.value.unshift(res.data.comment);
        newComment.value = '';
    } finally {
        sending.value = false;
    }
}

watch(
    () => props.item,
    (val) => {
        if (val && showComments.value) {
            loadComments();
        }
    }
);

function toggleComments() {
    showComments.value = !showComments.value;
    if (showComments.value) {
        loadComments();
    }
}
</script>

<template>
    <div v-if="item" class="fixed inset-0 z-50 flex flex-col bg-black/70 backdrop-blur-sm">
        <!-- Top Bar -->
        <div
            class="h-14 px-4 bg-surface-container-lowest border-b border-outline-variant flex items-center justify-between gap-4 shrink-0"
        >
            <div class="min-w-0 flex items-center gap-3">
                <iconify-icon icon="mdi:file-eye-outline" class="text-xl text-primary shrink-0"></iconify-icon>
                <div class="min-w-0">
                    <div class="font-display font-semibold text-sm truncate">{{ item.name }}</div>
                    <div class="text-[11px] font-mono text-on-surface-variant tabular-nums">
                        {{ formatBytes(item.size_bytes, locale) }} •
                        {{ item.extension?.toUpperCase() || item.mime_type }}
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button
                    v-if="canComment"
                    type="button"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border border-outline-variant hover:bg-surface-container-low transition"
                    @click="toggleComments"
                >
                    <iconify-icon icon="mdi:comment-text-outline" class="text-base"></iconify-icon>
                    {{ t('drive.comments') }}
                </button>
                <button
                    v-if="item.permission === 'owner'"
                    type="button"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-surface-container-low hover:bg-surface-container transition"
                    @click="emit('share', item)"
                >
                    <iconify-icon icon="mdi:share-variant-outline" class="text-base"></iconify-icon>
                    {{ t('drive.share') }}
                </button>
                <a
                    :href="downloadUrl"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-primary text-on-primary hover:bg-primary-container transition"
                >
                    <iconify-icon icon="mdi:download" class="text-base"></iconify-icon>
                    {{ t('drive.download') }}
                </a>
                <button
                    type="button"
                    class="p-1.5 rounded-lg hover:bg-surface-container text-on-surface-variant hover:text-on-surface transition"
                    :title="t('common.close')"
                    @click="emit('close')"
                >
                    <iconify-icon icon="mdi:close" class="text-xl"></iconify-icon>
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
                        class="px-4 py-2 rounded-lg bg-primary text-on-primary text-xs font-semibold"
                    >
                        {{ t('drive.download') }}
                    </a>
                </div>
            </div>

            <!-- Side Comments Drawer -->
            <aside
                v-if="showComments && canComment"
                class="w-80 shrink-0 border-l border-outline-variant bg-surface-container-lowest flex flex-col"
            >
                <div
                    class="px-4 py-3 border-b border-outline-variant/60 font-semibold text-sm flex items-center justify-between"
                >
                    <span>{{ t('drive.comments') }}</span>
                    <button
                        type="button"
                        class="text-on-surface-variant hover:text-on-surface"
                        @click="showComments = false"
                    >
                        <iconify-icon icon="mdi:close"></iconify-icon>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-4 space-y-3">
                    <div v-if="!comments.length" class="text-xs text-on-surface-variant text-center py-8">
                        Nenhum comentário ainda.
                    </div>
                    <div v-for="c in comments" :key="c.id" class="p-3 rounded-lg bg-surface-container-low space-y-1">
                        <div class="text-xs font-semibold text-on-surface">{{ c.author_name }}</div>
                        <p class="text-xs text-on-surface-variant whitespace-pre-wrap">{{ c.body }}</p>
                    </div>
                </div>

                <form class="p-3 border-t border-outline-variant/60 space-y-2" @submit.prevent="submitComment">
                    <textarea
                        v-model="newComment"
                        rows="2"
                        class="w-full rounded-lg border border-outline-variant bg-surface px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-primary/30"
                        :placeholder="t('drive.addComment')"
                    ></textarea>
                    <button
                        type="submit"
                        :disabled="sending || !newComment.trim()"
                        class="w-full py-1.5 rounded-lg bg-primary text-on-primary text-xs font-semibold disabled:opacity-50"
                    >
                        {{ t('drive.send') }}
                    </button>
                </form>
            </aside>
        </div>
    </div>
</template>
