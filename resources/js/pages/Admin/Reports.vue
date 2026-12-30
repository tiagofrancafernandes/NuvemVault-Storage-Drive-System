<script setup lang="ts">
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { PageProps } from '@/types';
import { formatDate } from '@/utils/format';

interface ReportRow {
    id: number;
    category: string;
    status: string;
    reporter_name: string;
    reporter_email: string;
    description: string;
    evidence_url: string | null;
    created_at: string;
    drive_item?: { name: string; uuid: string; is_quarantined: boolean } | null;
}

defineProps<{
    reports: { data: ReportRow[] };
}>();

const page = usePage<PageProps>();
const locale = computed(() => page.props.locale || 'pt-BR');

function updateReport(id: number, status: string, quarantine = false) {
    router.patch(route('admin.reports.update', id), { status, quarantine_item: quarantine });
}
</script>

<template>
    <AdminLayout>
        <template #title>Denúncias e Direitos Autorais</template>

        <div class="space-y-4">
            <div
                v-if="!reports.data.length"
                class="p-10 rounded-2xl bg-surface-container-lowest border border-outline-variant text-center text-sm text-on-surface-variant"
            >
                Nenhuma denúncia registrada.
            </div>

            <div
                v-for="r in reports.data"
                :key="r.id"
                class="rounded-2xl bg-surface-container-lowest border border-outline-variant/70 p-5 space-y-3"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span
                            class="px-2 py-0.5 rounded bg-error-container text-on-error-container text-xs font-semibold uppercase"
                        >
                            {{ r.category }}
                        </span>
                        <span class="px-2 py-0.5 rounded bg-surface-container-high text-xs font-semibold">
                            {{ r.status }}
                        </span>
                        <span class="text-xs text-on-surface-variant font-mono">
                            {{ formatDate(r.created_at, locale) }}
                        </span>
                    </div>
                    <div class="text-xs text-on-surface-variant">{{ r.reporter_name }} ({{ r.reporter_email }})</div>
                </div>

                <p class="text-sm text-on-surface">{{ r.description }}</p>
                <div v-if="r.drive_item" class="text-xs font-mono text-primary">Arquivo: {{ r.drive_item.name }}</div>
                <a
                    v-if="r.evidence_url"
                    :href="r.evidence_url"
                    target="_blank"
                    class="text-xs text-primary hover:underline inline-block"
                >
                    {{ r.evidence_url }}
                </a>

                <div class="flex flex-wrap gap-2 pt-2 border-t border-outline-variant/40">
                    <button
                        type="button"
                        class="px-3 py-1.5 rounded-lg bg-surface-container-low hover:bg-surface-container text-xs font-semibold"
                        @click="updateReport(r.id, 'reviewing')"
                    >
                        Em análise
                    </button>
                    <button
                        type="button"
                        class="px-3 py-1.5 rounded-lg bg-secondary text-on-secondary text-xs font-semibold"
                        @click="updateReport(r.id, 'resolved')"
                    >
                        Resolver
                    </button>
                    <button
                        v-if="r.drive_item"
                        type="button"
                        class="px-3 py-1.5 rounded-lg bg-error text-on-error text-xs font-semibold"
                        @click="updateReport(r.id, 'resolved', true)"
                    >
                        Resolver + Quarentena
                    </button>
                    <button
                        type="button"
                        class="px-3 py-1.5 rounded-lg text-on-surface-variant hover:bg-surface-container-low text-xs font-semibold"
                        @click="updateReport(r.id, 'dismissed')"
                    >
                        Arquivar
                    </button>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
