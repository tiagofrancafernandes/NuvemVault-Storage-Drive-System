<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { PageProps } from '@/types';
import { formatBytes, formatDate } from '@/utils/format';

defineProps<{
    metrics: {
        total_users: number;
        suspended_users: number;
        active_subscriptions: number;
        total_files: number;
        total_used_bytes: number;
        open_reports: number;
        infected_count: number;
        clamav_available: boolean;
    };
    recentScans: Array<{
        id: number;
        scope: string;
        status: string;
        files_scanned: number;
        threats_found: number;
        created_at: string;
        drive_item?: { name: string } | null;
    }>;
    recentReports: Array<{
        id: number;
        category: string;
        status: string;
        reporter_name: string;
        created_at: string;
    }>;
}>();

const page = usePage<PageProps>();
const locale = computed(() => page.props.locale || 'pt-BR');
</script>

<template>
    <AdminLayout>
        <template #title>Superadmin — Visão Geral</template>

        <div class="space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/70 space-y-1">
                    <div class="text-xs text-on-surface-variant font-medium">Usuários totais</div>
                    <div class="font-display text-3xl font-bold tabular-nums">{{ metrics.total_users }}</div>
                    <div class="text-[11px] text-error font-mono">{{ metrics.suspended_users }} suspensos</div>
                </div>

                <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/70 space-y-1">
                    <div class="text-xs text-on-surface-variant font-medium">Armazenamento utilizado</div>
                    <div class="font-display text-3xl font-bold tabular-nums">
                        {{ formatBytes(metrics.total_used_bytes, locale) }}
                    </div>
                    <div class="text-[11px] text-on-surface-variant font-mono">{{ metrics.total_files }} arquivos</div>
                </div>

                <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/70 space-y-1">
                    <div class="text-xs text-on-surface-variant font-medium">Denúncias abertas</div>
                    <div class="font-display text-3xl font-bold text-tertiary tabular-nums">
                        {{ metrics.open_reports }}
                    </div>
                    <Link
                        :href="route('admin.reports.index')"
                        class="text-[11px] text-primary font-semibold hover:underline"
                    >
                        Abrir fila →
                    </Link>
                </div>

                <div class="p-5 rounded-2xl bg-surface-container-lowest border border-outline-variant/70 space-y-1">
                    <div class="text-xs text-on-surface-variant font-medium">Motor Antivírus ClamAV</div>
                    <div
                        class="font-display text-xl font-bold"
                        :class="metrics.clamav_available ? 'text-secondary' : 'text-error'"
                    >
                        {{ metrics.clamav_available ? 'Online' : 'Indisponível' }}
                    </div>
                    <div class="text-[11px] text-error font-mono">{{ metrics.infected_count }} em quarentena</div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div class="rounded-2xl bg-surface-container-lowest border border-outline-variant/70 p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display font-semibold text-base">Varreduras ClamAV recentes</h2>
                        <Link
                            :href="route('admin.virus-scans.index')"
                            class="text-xs text-primary font-semibold hover:underline"
                        >
                            Ver todas
                        </Link>
                    </div>
                    <div v-if="!recentScans.length" class="text-xs text-on-surface-variant py-4">
                        Nenhuma varredura executada ainda.
                    </div>
                    <div v-else class="divide-y divide-outline-variant/40 text-xs">
                        <div v-for="s in recentScans" :key="s.id" class="py-2.5 flex items-center justify-between">
                            <div>
                                <div class="font-medium">{{ s.drive_item?.name || 'Item removido' }}</div>
                                <div class="text-[11px] text-on-surface-variant font-mono">
                                    {{ s.scope }} • {{ s.files_scanned }} arq.
                                </div>
                            </div>
                            <span
                                class="px-2 py-0.5 rounded font-semibold"
                                :class="
                                    s.status === 'clean'
                                        ? 'bg-secondary-container/60 text-on-secondary-container'
                                        : s.status === 'infected'
                                          ? 'bg-error-container text-on-error-container'
                                          : 'bg-surface-container-high text-on-surface-variant'
                                "
                            >
                                {{ s.status }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl bg-surface-container-lowest border border-outline-variant/70 p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display font-semibold text-base">Denúncias recentes</h2>
                        <Link
                            :href="route('admin.reports.index')"
                            class="text-xs text-primary font-semibold hover:underline"
                        >
                            Moderar
                        </Link>
                    </div>
                    <div v-if="!recentReports.length" class="text-xs text-on-surface-variant py-4">
                        Nenhuma denúncia registrada.
                    </div>
                    <div v-else class="divide-y divide-outline-variant/40 text-xs">
                        <div v-for="r in recentReports" :key="r.id" class="py-2.5 flex items-center justify-between">
                            <div>
                                <div class="font-medium">{{ r.reporter_name }}</div>
                                <div class="text-[11px] text-on-surface-variant font-mono">
                                    {{ r.category }} • {{ formatDate(r.created_at, locale) }}
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded bg-surface-container-high font-semibold">
                                {{ r.status }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
