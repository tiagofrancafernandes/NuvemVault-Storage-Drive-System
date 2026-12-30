<script setup lang="ts">
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { PageProps } from '@/types';
import { formatDate } from '@/utils/format';

const props = defineProps<{
    scans: {
        data: Array<{
            id: number;
            scope: string;
            engine: string;
            status: string;
            files_scanned: number;
            threats_found: number;
            signature: string | null;
            created_at: string;
            drive_item?: { name: string } | null;
            requested_by?: { name: string } | null;
        }>;
    };
    scannableItems: Array<{
        id: number;
        uuid: string;
        name: string;
        type: string;
        virus_status: string;
        owner?: { name: string } | null;
    }>;
    clamavAvailable: boolean;
    clamavBinary: string;
}>();

const page = usePage<PageProps>();
const locale = computed(() => page.props.locale || 'pt-BR');
const selectedUuid = ref(props.scannableItems[0]?.uuid || '');
const runSync = ref(true);

function triggerScan() {
    if (!selectedUuid.value) return;
    router.post(route('admin.virus-scans.run'), {
        item_uuid: selectedUuid.value,
        sync: runSync.value,
    });
}
</script>

<template>
    <AdminLayout>
        <template #title>Análise de Vírus (ClamAV)</template>

        <div class="space-y-6">
            <div class="rounded-2xl bg-surface-container-lowest border border-outline-variant/70 p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display font-semibold text-base">Disparar Varredura Antivírus</h2>
                        <p class="text-xs text-on-surface-variant font-mono">Binário: {{ clamavBinary }}</p>
                    </div>
                    <span
                        class="px-3 py-1 rounded-full text-xs font-semibold"
                        :class="
                            clamavAvailable
                                ? 'bg-secondary-container/60 text-on-secondary-container'
                                : 'bg-error-container text-on-error-container'
                        "
                    >
                        {{ clamavAvailable ? 'ClamAV Disponível' : 'ClamAV Indisponível' }}
                    </span>
                </div>

                <form class="flex flex-col sm:flex-row gap-3" @submit.prevent="triggerScan">
                    <select
                        v-model="selectedUuid"
                        required
                        class="flex-1 rounded-lg border border-outline-variant bg-surface px-3 py-2 text-sm"
                    >
                        <option v-for="it in scannableItems" :key="it.uuid" :value="it.uuid">
                            [{{ it.type === 'folder' ? 'Pasta' : 'Arquivo' }}] {{ it.name }} ({{
                                it.owner?.name || '—'
                            }})
                        </option>
                    </select>
                    <label class="inline-flex items-center gap-2 text-xs text-on-surface-variant whitespace-nowrap">
                        <input v-model="runSync" type="checkbox" class="rounded border-outline-variant" />
                        Executar imediatamente
                    </label>
                    <button
                        type="submit"
                        class="px-5 py-2 rounded-lg bg-primary text-on-primary text-xs font-semibold hover:bg-primary-container transition"
                    >
                        Iniciar varredura
                    </button>
                </form>
            </div>

            <div class="rounded-2xl bg-surface-container-lowest border border-outline-variant/70 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr
                            class="border-b border-outline-variant/60 text-left text-[11px] uppercase tracking-wider text-on-surface-variant bg-surface-container-low/50"
                        >
                            <th class="px-5 py-3">Item</th>
                            <th class="px-4 py-3">Escopo</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Arquivos / Ameaças</th>
                            <th class="px-4 py-3">Assinatura</th>
                            <th class="px-4 py-3">Data</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/40 text-xs">
                        <tr v-if="!scans.data.length">
                            <td colspan="6" class="px-5 py-8 text-center text-on-surface-variant">
                                Nenhuma varredura registrada.
                            </td>
                        </tr>
                        <tr v-for="s in scans.data" :key="s.id">
                            <td class="px-5 py-3 font-medium">{{ s.drive_item?.name || '—' }}</td>
                            <td class="px-4 py-3 font-mono">{{ s.scope }}</td>
                            <td class="px-4 py-3">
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
                            </td>
                            <td class="px-4 py-3 font-mono tabular-nums">
                                {{ s.files_scanned }} / {{ s.threats_found }}
                            </td>
                            <td class="px-4 py-3 font-mono text-error">{{ s.signature || '—' }}</td>
                            <td class="px-4 py-3 font-mono text-on-surface-variant">
                                {{ formatDate(s.created_at, locale) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
