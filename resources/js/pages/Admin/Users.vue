<script setup lang="ts">
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { PageProps, QuotaSummary } from '@/types';
import { formatBytes } from '@/utils/format';

interface AdminUserRow {
    id: number;
    name: string;
    email: string;
    role: string;
    status: 'active' | 'suspended';
    courtesy_storage_bytes: number;
    lifetime_storage_bytes: number;
    quota: QuotaSummary;
    subscription: {
        id: number;
        plan_id: number;
        plan_slug: string | null;
        current_period_end: string | null;
    } | null;
}

const props = defineProps<{
    users: { data: AdminUserRow[] };
    plans: Array<{ id: number; slug: string; name_pt: string; name_en: string; storage_bytes: number }>;
    filters: { q: string; status: string };
}>();

const page = usePage<PageProps>();
const locale = computed(() => page.props.locale || 'pt-BR');
const search = ref(props.filters.q || '');
const selectedUser = ref<AdminUserRow | null>(null);
const courtesyMb = ref(5120);
const lifetimeMb = ref(10240);
const selectedPlanId = ref<number>(props.plans[0]?.id || 1);
const periodEnd = ref('');

function filterUsers() {
    router.get(route('admin.users.index'), { q: search.value || undefined }, { preserveState: true, replace: true });
}

function toggleSuspend(u: AdminUserRow) {
    const next = u.status === 'suspended' ? 'active' : 'suspended';
    router.patch(route('admin.users.status', u.id), { status: next });
}

function openManage(u: AdminUserRow) {
    selectedUser.value = u;
    selectedPlanId.value = u.subscription?.plan_id || props.plans[0]?.id || 1;
    periodEnd.value = u.subscription?.current_period_end || '';
}

function submitCourtesy() {
    if (!selectedUser.value) return;
    router.post(
        route('admin.users.storage', selectedUser.value.id),
        { megabytes: courtesyMb.value, mode: 'add' },
        { onSuccess: () => (selectedUser.value = null) }
    );
}

function submitLifetime() {
    if (!selectedUser.value) return;
    router.post(
        route('admin.users.lifetime', selectedUser.value.id),
        { megabytes: lifetimeMb.value },
        { onSuccess: () => (selectedUser.value = null) }
    );
}

function submitSubscription() {
    if (!selectedUser.value) return;
    router.patch(
        route('admin.users.subscription', selectedUser.value.id),
        { plan_id: selectedPlanId.value, current_period_end: periodEnd.value || null },
        { onSuccess: () => (selectedUser.value = null) }
    );
}
</script>

<template>
    <AdminLayout>
        <template #title>Usuários, Armazenamento & Planos</template>

        <div class="space-y-5">
            <form class="flex gap-2 max-w-md" @submit.prevent="filterUsers">
                <input
                    v-model="search"
                    type="search"
                    placeholder="Buscar por nome ou e-mail..."
                    class="flex-1 rounded-lg border border-outline-variant bg-surface-container-lowest px-3 py-2 text-sm"
                />
                <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-on-primary text-xs font-semibold">
                    Buscar
                </button>
            </form>

            <div class="rounded-2xl bg-surface-container-lowest border border-outline-variant/70 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr
                            class="border-b border-outline-variant/60 text-left text-[11px] uppercase tracking-wider text-on-surface-variant bg-surface-container-low/50"
                        >
                            <th class="px-5 py-3">Usuário</th>
                            <th class="px-4 py-3">Plano</th>
                            <th class="px-4 py-3">Uso / Total</th>
                            <th class="px-4 py-3">Vitalício / Cortesia</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/40 text-xs">
                        <tr v-for="u in users.data" :key="u.id" class="hover:bg-surface-container-low/50">
                            <td class="px-5 py-3">
                                <div class="font-semibold">{{ u.name }}</div>
                                <div class="text-on-surface-variant font-mono">{{ u.email }}</div>
                            </td>
                            <td class="px-4 py-3 font-medium">
                                {{ u.quota.plan_name_pt }}
                                <div
                                    v-if="u.subscription?.current_period_end"
                                    class="text-[10px] font-mono text-on-surface-variant"
                                >
                                    Renova: {{ u.subscription.current_period_end }}
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono tabular-nums">
                                {{ formatBytes(u.quota.used_bytes, locale) }} /
                                {{ formatBytes(u.quota.total_bytes, locale) }}
                            </td>
                            <td class="px-4 py-3 font-mono tabular-nums text-on-surface-variant">
                                V: {{ formatBytes(u.lifetime_storage_bytes, locale) }} • C:
                                {{ formatBytes(u.courtesy_storage_bytes, locale) }}
                            </td>
                            <td class="px-4 py-3">
                                <span
                                    class="px-2 py-0.5 rounded font-semibold"
                                    :class="
                                        u.status === 'active'
                                            ? 'bg-secondary-container/60 text-on-secondary-container'
                                            : 'bg-error-container text-on-error-container'
                                    "
                                >
                                    {{ u.status === 'active' ? 'Ativo' : 'Suspenso' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <button
                                    type="button"
                                    class="px-2.5 py-1 rounded bg-surface-container hover:bg-surface-container-high font-semibold"
                                    @click="openManage(u)"
                                >
                                    Gerenciar
                                </button>
                                <button
                                    v-if="u.role !== 'superadmin'"
                                    type="button"
                                    class="px-2.5 py-1 rounded font-semibold"
                                    :class="
                                        u.status === 'suspended'
                                            ? 'text-secondary hover:bg-secondary-container/30'
                                            : 'text-error hover:bg-error-container/40'
                                    "
                                    @click="toggleSuspend(u)"
                                >
                                    {{ u.status === 'suspended' ? 'Reativar' : 'Suspender' }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Manage User Modal -->
        <div
            v-if="selectedUser"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
        >
            <div
                class="w-full max-w-lg rounded-2xl bg-surface-container-lowest border border-outline-variant p-6 shadow-xl space-y-5"
            >
                <div class="flex items-center justify-between">
                    <h3 class="font-display font-semibold text-lg">{{ selectedUser.name }}</h3>
                    <button type="button" @click="selectedUser = null">
                        <iconify-icon icon="mdi:close" class="text-xl"></iconify-icon>
                    </button>
                </div>

                <!-- Courtesy storage -->
                <form class="p-4 rounded-xl bg-surface-container-low space-y-2" @submit.prevent="submitCourtesy">
                    <div class="text-xs font-semibold">Liberação Manual / Cortesia (MB)</div>
                    <div class="flex gap-2">
                        <input
                            v-model.number="courtesyMb"
                            type="number"
                            min="1"
                            class="flex-1 rounded-lg border border-outline-variant bg-surface px-3 py-1.5 text-xs font-mono"
                        />
                        <button
                            type="submit"
                            class="px-3 py-1.5 rounded-lg bg-primary text-on-primary text-xs font-semibold"
                        >
                            Adicionar
                        </button>
                    </div>
                </form>

                <!-- Lifetime grant -->
                <form class="p-4 rounded-xl bg-surface-container-low space-y-2" @submit.prevent="submitLifetime">
                    <div class="text-xs font-semibold">Conceder Espaço Vitalício (MB)</div>
                    <div class="flex gap-2">
                        <input
                            v-model.number="lifetimeMb"
                            type="number"
                            min="100"
                            class="flex-1 rounded-lg border border-outline-variant bg-surface px-3 py-1.5 text-xs font-mono"
                        />
                        <button
                            type="submit"
                            class="px-3 py-1.5 rounded-lg bg-secondary text-on-secondary text-xs font-semibold"
                        >
                            Aplicar
                        </button>
                    </div>
                </form>

                <!-- Subscription & renewal date -->
                <form class="p-4 rounded-xl bg-surface-container-low space-y-2" @submit.prevent="submitSubscription">
                    <div class="text-xs font-semibold">Plano & Data de Renovação</div>
                    <div class="grid grid-cols-2 gap-2">
                        <select
                            v-model="selectedPlanId"
                            class="rounded-lg border border-outline-variant bg-surface px-3 py-1.5 text-xs"
                        >
                            <option v-for="p in plans" :key="p.id" :value="p.id">{{ p.name_pt }}</option>
                        </select>
                        <input
                            v-model="periodEnd"
                            type="date"
                            class="rounded-lg border border-outline-variant bg-surface px-3 py-1.5 text-xs font-mono"
                        />
                    </div>
                    <button
                        type="submit"
                        class="w-full py-1.5 rounded-lg bg-primary text-on-primary text-xs font-semibold"
                    >
                        Salvar assinatura
                    </button>
                </form>
            </div>
        </div>
    </AdminLayout>
</template>
