<script setup lang="ts">
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import type { PageProps, Plan } from '@/types';
import { formatBytes, formatCurrency } from '@/utils/format';

defineProps<{
    plans: Plan[];
}>();

const page = usePage<PageProps>();
const locale = computed(() => page.props.locale || 'pt-BR');

function toggleActive(plan: Plan) {
    router.patch(route('admin.plans.update', plan.id), {
        name_pt: plan.name_pt,
        name_en: plan.name_en,
        storage_gb: Number((plan.storage_bytes / 1024 ** 3).toFixed(2)),
        monthly_price_cents: plan.monthly_price_cents,
        max_teams: plan.max_teams,
        is_featured: plan.is_featured,
        is_active: !plan.is_active,
    });
}
</script>

<template>
    <AdminLayout>
        <template #title>Gerenciamento de Planos</template>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
            <div
                v-for="plan in plans"
                :key="plan.id"
                class="rounded-2xl bg-surface-container-lowest border border-outline-variant/70 p-5 space-y-3"
            >
                <div class="flex items-center justify-between">
                    <div class="font-display font-semibold text-base">{{ plan.name_pt }}</div>
                    <span
                        class="px-2 py-0.5 rounded text-[10px] font-semibold"
                        :class="
                            plan.is_active
                                ? 'bg-secondary-container/60 text-on-secondary-container'
                                : 'bg-error-container text-on-error-container'
                        "
                    >
                        {{ plan.is_active ? 'Ativo' : 'Inativo' }}
                    </span>
                </div>

                <div class="font-display text-2xl font-bold tabular-nums">
                    {{ formatCurrency(plan.monthly_price_cents, locale, plan.currency) }}
                    <span class="text-xs font-normal text-on-surface-variant">/mês</span>
                </div>

                <div class="text-xs font-mono text-primary font-semibold">
                    {{ formatBytes(plan.storage_bytes, locale) }}
                </div>
                <div class="text-xs text-on-surface-variant">Assinaturas: {{ plan.subscriptions_count || 0 }}</div>

                <button
                    type="button"
                    class="w-full py-1.5 rounded-lg border border-outline-variant text-xs font-semibold hover:bg-surface-container-low"
                    @click="toggleActive(plan)"
                >
                    {{ plan.is_active ? 'Desativar' : 'Ativar' }}
                </button>
            </div>
        </div>
    </AdminLayout>
</template>
