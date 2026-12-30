<script setup lang="ts">
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useUiPreferences, type CommentDrawerSize, type CommentSort } from '@/composables/useUiPreferences';
import { renderSafeMarkdown } from '@/utils/markdown';
import { formatDate } from '@/utils/format';
import type { DriveComment } from '@/types';

defineProps<{
    comments: DriveComment[];
    sending: boolean;
    hasMore?: boolean;
    loadingMore?: boolean;
}>();

const emit = defineEmits<{
    close: [];
    submit: [body: string];
    edit: [payload: { id: number; body: string }];
    delete: [id: number];
    toggleHidden: [id: number];
    loadMore: [];
    changeSort: [sort: CommentSort];
}>();

const { t, locale } = useI18n();
const { showCommentHints, toggleCommentHints, commentDrawerSize, setCommentDrawerSize, commentSort, setCommentSort } =
    useUiPreferences();

const draft = ref('');
const editingId = ref<number | null>(null);
const editingBody = ref('');
const pendingDelete = ref<DriveComment | null>(null);

function handleSortToggle() {
    const next: CommentSort = commentSort.value === 'latest' ? 'oldest' : 'latest';
    setCommentSort(next);
    emit('changeSort', next);
}

function submit() {
    const body = draft.value.trim();
    if (!body) {
        return;
    }

    emit('submit', body);
    draft.value = '';
}

function startEdit(comment: DriveComment) {
    editingId.value = comment.id;
    editingBody.value = comment.body;
}

function cancelEdit() {
    editingId.value = null;
    editingBody.value = '';
}

function saveEdit(commentId: number) {
    const body = editingBody.value.trim();
    if (!body) {
        return;
    }

    emit('edit', { id: commentId, body });
    cancelEdit();
}

function confirmDelete() {
    if (!pendingDelete.value) {
        return;
    }

    emit('delete', pendingDelete.value.id);
    pendingDelete.value = null;
}
</script>

<template>
    <aside
        :class="[
            'shrink-0 border-l border-outline-variant/45 bg-surface-container-lowest flex flex-col transition-all duration-150',
            {
                'w-80': commentDrawerSize === 'md',
                'w-[460px] max-w-[55vw]': commentDrawerSize === 'lg',
                'w-[600px] max-w-[70vw]': commentDrawerSize === 'xl',
            },
        ]"
    >
        <!-- Header with sort & persisted width toggles -->
        <div class="px-3.5 py-2.5 border-b border-outline-variant/40 flex items-center justify-between gap-2 shrink-0">
            <span class="font-semibold text-xs text-on-surface">{{ t('drive.comments') }}</span>

            <div class="flex items-center gap-1">
                <button
                    type="button"
                    class="inline-flex items-center gap-1 h-6 px-1.5 rounded bg-surface-container-low text-[10px] font-medium text-on-surface-variant hover:text-primary transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25"
                    :title="commentSort === 'latest' ? 'Exibindo mais recentes' : 'Exibindo mais antigos'"
                    @click="handleSortToggle"
                >
                    <iconify-icon
                        :icon="
                            commentSort === 'latest'
                                ? 'mdi:sort-clock-descending-outline'
                                : 'mdi:sort-clock-ascending-outline'
                        "
                        class="text-xs"
                    ></iconify-icon>
                    <span>{{ commentSort === 'latest' ? 'Recentes' : 'Antigos' }}</span>
                </button>

                <div class="inline-flex items-center rounded bg-surface-container-low p-0.5 text-[10px] font-mono">
                    <button
                        v-for="opt in ['md', 'lg', 'xl'] as CommentDrawerSize[]"
                        :key="opt"
                        type="button"
                        :title="`Largura ${opt.toUpperCase()}`"
                        :class="[
                            'px-1.5 py-0.5 rounded-sm uppercase transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                            {
                                'bg-surface-container-lowest text-primary font-semibold shadow-xs':
                                    commentDrawerSize === opt,
                                'text-on-surface-variant hover:text-on-surface': commentDrawerSize !== opt,
                            },
                        ]"
                        @click="setCommentDrawerSize(opt)"
                    >
                        {{ opt }}
                    </button>
                </div>

                <button
                    type="button"
                    class="w-6 h-6 rounded inline-flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition-colors duration-150"
                    :title="t('common.close')"
                    @click="emit('close')"
                >
                    <iconify-icon icon="mdi:close" class="text-base"></iconify-icon>
                </button>
            </div>
        </div>

        <!-- Comments List -->
        <div class="flex-1 overflow-y-auto p-3.5 space-y-2.5">
            <button
                v-if="hasMore && commentSort === 'latest'"
                type="button"
                :disabled="loadingMore"
                class="w-full py-1.5 rounded bg-surface-container-low hover:bg-surface-container text-[11px] font-semibold text-primary transition-colors disabled:opacity-50"
                @click="emit('loadMore')"
            >
                {{ loadingMore ? 'Carregando...' : 'Carregar anteriores' }}
            </button>

            <div v-if="!comments.length" class="text-xs text-on-surface-variant text-center py-8">
                Nenhum comentário ainda.
            </div>
            <div
                v-for="c in comments"
                :key="c.id"
                :class="[
                    'p-3 rounded space-y-1.5 border transition-colors',
                    {
                        'bg-surface-container-low/60 border-dashed border-outline-variant/60 opacity-80': c.is_hidden,
                        'bg-surface-container-low border-transparent': !c.is_hidden,
                    },
                    'group',
                ]"
            >
                <div
                    class="flex items-start justify-between gap-2 border-b-[0.1rem] border-dashed border-outline-variant/70 pb-1"
                >
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-xs font-semibold text-on-surface truncate">{{ c.author_name }}</span>
                            <span
                                v-if="c.is_hidden"
                                class="px-1.5 py-0.5 rounded-sm bg-tertiary-container/20 text-tertiary text-[9px] font-semibold"
                            >
                                Oculto
                            </span>
                        </div>
                        <div class="text-[10px] text-on-surface-variant italic flex gap-x-2">
                            <span class="text-[10px]" :title="`Created at ${c.created_at}`">
                                {{ formatDate(c.created_at, locale) }}
                            </span>
                            <span
                                v-if="c.edited_at"
                                class="text-[10px] text-on-surface-variant italic"
                                :title="`Edited at ${c.edited_at}`"
                            >
                                Editado em {{ formatDate(c.edited_at, locale) }}
                            </span>
                        </div>
                    </div>

                    <div class="inline-flex items-center gap-0.5 shrink-0">
                        <template v-if="c.can_edit || c.can_delete || c.can_toggle_hidden">
                            <button
                                v-if="c.can_toggle_hidden"
                                type="button"
                                class="invisible group-hover:visible w-6 h-6 rounded inline-flex items-center justify-center text-on-surface-variant hover:text-tertiary hover:bg-surface-container transition-colors"
                                :title="c.is_hidden ? 'Reexibir comentário' : 'Ocultar comentário'"
                                @click="emit('toggleHidden', c.id)"
                            >
                                <iconify-icon
                                    :icon="c.is_hidden ? 'mdi:eye-outline' : 'mdi:eye-off-outline'"
                                    class="text-xs"
                                ></iconify-icon>
                            </button>
                            <button
                                v-if="c.can_edit"
                                type="button"
                                class="invisible group-hover:visible w-6 h-6 rounded inline-flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface-container transition-colors"
                                title="Editar comentário"
                                @click="startEdit(c)"
                            >
                                <iconify-icon icon="mdi:pencil-outline" class="text-xs"></iconify-icon>
                            </button>
                            <button
                                v-if="c.can_delete"
                                type="button"
                                class="invisible group-hover:visible w-6 h-6 rounded inline-flex items-center justify-center text-on-surface-variant hover:text-error hover:bg-error-container/40 transition-colors"
                                title="Excluir comentário"
                                @click="pendingDelete = c"
                            >
                                <iconify-icon icon="mdi:delete-outline" class="text-xs"></iconify-icon>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Inline Editor -->
                <div v-if="editingId === c.id" class="space-y-1.5 pt-1">
                    <textarea
                        v-model="editingBody"
                        rows="3"
                        class="w-full rounded border border-outline-variant/50 bg-surface px-2.5 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-primary/25 resize-y min-h-48 max-h-96"
                        @keydown.ctrl.enter.prevent="saveEdit(c.id)"
                        @keydown.meta.enter.prevent="saveEdit(c.id)"
                    ></textarea>
                    <div class="flex justify-end gap-1.5">
                        <button
                            type="button"
                            class="px-2.5 py-1 rounded text-[11px] font-medium text-on-surface-variant hover:bg-surface-container"
                            @click="cancelEdit"
                        >
                            Cancelar
                        </button>
                        <button
                            type="button"
                            class="px-2.5 py-1 rounded bg-primary text-on-primary text-[11px] font-semibold"
                            @click="saveEdit(c.id)"
                        >
                            Salvar
                        </button>
                    </div>
                </div>

                <!-- Safe HTML-escaped Markdown only -->
                <!-- eslint-disable-next-line vue/no-v-html -->
                <div
                    v-else
                    class="text-xs text-on-surface-variant leading-relaxed break-words"
                    v-html="renderSafeMarkdown(c.body)"
                ></div>
            </div>

            <button
                v-if="hasMore && commentSort === 'oldest'"
                type="button"
                :disabled="loadingMore"
                class="w-full py-1.5 rounded bg-surface-container-low hover:bg-surface-container text-[11px] font-semibold text-primary transition-colors disabled:opacity-50"
                @click="emit('loadMore')"
            >
                {{ loadingMore ? 'Carregando...' : 'Carregar mais' }}
            </button>
        </div>

        <!-- Composer -->
        <form class="p-3 border-t border-outline-variant/40 space-y-2 shrink-0" @submit.prevent="submit">
            <div class="flex items-center justify-between">
                <button
                    type="button"
                    class="inline-flex items-center gap-1 text-[10px] font-medium text-on-surface-variant hover:text-primary transition-colors duration-150"
                    @click="toggleCommentHints"
                >
                    <iconify-icon
                        :icon="showCommentHints ? 'mdi:eye-off-outline' : 'mdi:help-circle-outline'"
                        class="text-xs"
                    ></iconify-icon>
                    <span>{{ showCommentHints ? 'Ocultar dicas' : 'Mostrar dicas' }}</span>
                </button>
            </div>

            <div
                v-if="showCommentHints"
                class="px-2.5 py-2 rounded bg-surface-container-low border border-outline-variant/40 text-[10px] text-on-surface-variant space-y-1 leading-relaxed"
            >
                <div>
                    <kbd class="px-1 py-0.5 rounded-sm bg-surface-container-high font-mono">Enter</kbd>
                    /
                    <kbd class="px-1 py-0.5 rounded-sm bg-surface-container-high font-mono">Shift+Enter</kbd>
                    quebra linha ·
                    <kbd class="px-1 py-0.5 rounded-sm bg-surface-container-high font-mono">Ctrl+Enter</kbd>
                    envia
                </div>
                <div class="font-mono text-[10px]">**negrito** · *itálico* · ~~tachado~~ · `código` · - lista</div>
            </div>

            <textarea
                v-model="draft"
                rows="3"
                class="w-full rounded border border-outline-variant/50 bg-surface px-3 py-2 text-xs focus:outline-none focus:ring-1 focus:ring-primary/25 resize-y min-h-24 max-h-96"
                :placeholder="t('drive.addComment')"
                @keydown.ctrl.enter.prevent="submit"
                @keydown.meta.enter.prevent="submit"
            ></textarea>

            <button
                type="submit"
                :disabled="sending || !draft.trim()"
                class="w-full h-8 rounded bg-primary text-on-primary text-xs font-semibold hover:bg-primary-container transition-colors duration-150 disabled:opacity-50"
            >
                {{ t('drive.send') }}
            </button>
        </form>
    </aside>

    <!-- Centered Delete Confirmation Modal above preview -->
    <div
        v-if="pendingDelete"
        class="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
        @click.stop="pendingDelete = null"
    >
        <div
            class="w-full max-w-sm rounded-md bg-surface-container-lowest border border-outline-variant/50 p-5 shadow-2xl space-y-4"
            @click.stop
        >
            <div class="flex items-center gap-2.5">
                <div
                    class="w-8 h-8 rounded-full bg-error-container text-error flex items-center justify-center shrink-0"
                >
                    <iconify-icon icon="mdi:delete-alert-outline" class="text-lg"></iconify-icon>
                </div>
                <h3 class="font-display font-semibold text-sm text-on-surface">Excluir comentário?</h3>
            </div>

            <p class="text-xs text-on-surface-variant leading-relaxed">
                Tem certeza que deseja excluir este comentário? Esta ação não pode ser desfeita na interface.
            </p>

            <div class="flex justify-end gap-2">
                <button
                    type="button"
                    class="px-3.5 py-1.5 rounded text-xs font-semibold text-on-surface-variant hover:bg-surface-container-low"
                    @click="pendingDelete = null"
                >
                    Cancelar
                </button>
                <button
                    type="button"
                    class="px-3.5 py-1.5 rounded bg-error text-on-error text-xs font-semibold hover:opacity-90"
                    @click="confirmDelete"
                >
                    Excluir
                </button>
            </div>
        </div>
    </div>
</template>
