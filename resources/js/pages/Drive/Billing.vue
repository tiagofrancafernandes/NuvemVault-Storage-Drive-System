<script setup lang="ts">
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import DriveLayout from '@/layouts/DriveLayout.vue';
import type { LifetimeQuote, PageProps, Plan, QuotaSummary } from '@/types';
import { formatBytes, formatCurrency, formatDate } from '@/utils/format';

const props = defineProps<{
    plans: Plan[];
    activeSubscription: {
        id: number;
        plan_slug: string | null;
        status: string;
        current_period_end: string | null;
    } | null;
    quota: QuotaSummary;
    lifetimePresets: LifetimeQuote[];
    lifetimeConfig: {
        price_per_gb_cents: number;
        min_mb: number;
        discount_tiers: Array<{ min_gb: number; discount_percent: number }>;
    };
    lifetimeHistory: Array<{
        id: number;
        bytes_added: number;
        discount_percent: number;
        total_price_cents: number;
        source: string;
        created_at: string;
    }>;
}>();

const page = usePage<PageProps>();
const { t } = useI18n();
const locale = computed(() => page.props.locale || 'pt-BR');
const isDemo = computed(() => Boolean(page.props.auth.user?.is_demo));
const customMb = ref(15360);

const activeQuote = computed(() => {
    const mb = Math.max(props.lifetimeConfig.min_mb, Number(customMb.value) || props.lifetimeConfig.min_mb);
    const gb = mb / 1024;
    const tiers = [...props.lifetimeConfig.discount_tiers].sort((a, b) => b.min_gb - a.min_gb);
    let discountPercent = 0;
    for (const tier of tiers) {
        if (gb >= tier.min_gb) {
            discountPercent = tier.discount_percent;
            break;
        }
    }
    const subtotalCents = Math.round(gb * props.lifetimeConfig.price_per_gb_cents);
    const discountCents = Math.round(subtotalCents * (discountPercent / 100));
    return {
        megabytes: mb,
        gigabytes: Number(gb.toFixed(gb >= 10 ? 0 : 1)),
        subtotalCents,
        discountPercent,
        totalCents: Math.max(0, subtotalCents - discountCents),
    };
});

function subscribe(planSlug: string) {
    router.post(route('drive.billing.subscribe'), { plan_slug: planSlug });
}

function purchaseLifetime() {
    router.post(route('drive.billing.lifetime'), { megabytes: activeQuote.value.megabytes });
}
</script>

<template>
    <DriveLayout>
        <div class="space-y-8">
            <div>
                <h1 class="font-display text-2xl font-bold">{{ t('nav.billing') }}</h1>
                <p class="text-xs text-on-surface-variant">
                    {{ formatBytes(quota.used_bytes, locale) }} utilizados de
                    <strong class="text-on-surface">{{ formatBytes(quota.total_bytes, locale) }}</strong>
                    (Plano: {{ formatBytes(quota.plan_bytes, locale) }} • Vitalício:
                    {{ formatBytes(quota.lifetime_bytes, locale) }} • Cortesia:
                    {{ formatBytes(quota.courtesy_bytes, locale) }})
                </p>
            </div>

            <!-- Plans Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
                <div
                    v-for="plan in plans"
                    :key="plan.id"
                    class="rounded-2xl p-5 bg-surface-container-lowest border flex flex-col gap-4"
                    :class="
                        quota.plan_slug === plan.slug
                            ? 'border-primary ring-2 ring-primary/15'
                            : 'border-outline-variant/70'
                    "
                >
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="font-display font-semibold text-base">
                                {{ locale === 'pt-BR' ? plan.name_pt : plan.name_en }}
                            </span>
                            <span
                                v-if="quota.plan_slug === plan.slug"
                                class="px-2 py-0.5 rounded bg-primary text-on-primary text-[10px] font-semibold"
                            >
                                Atual
                            </span>
                        </div>
                        <div class="font-display text-2xl font-bold mt-1 tabular-nums">
                            {{ formatCurrency(plan.monthly_price_cents, locale, plan.currency) }}
                            <span class="text-xs font-normal text-on-surface-variant">{{ t('home.perMonth') }}</span>
                        </div>
                        <div class="font-mono text-xs text-primary font-semibold">
                            {{ formatBytes(plan.storage_bytes, locale) }}
                        </div>
                    </div>

                    <button
                        type="button"
                        :disabled="quota.plan_slug === plan.slug || isDemo"
                        class="mt-auto w-full py-2 rounded-lg text-xs font-semibold transition disabled:opacity-50 disabled:cursor-not-allowed"
                        :class="
                            quota.plan_slug === plan.slug
                                ? 'bg-surface-container text-on-surface-variant cursor-default'
                                : 'bg-primary text-on-primary hover:bg-primary-container'
                        "
                        @click="subscribe(plan.slug)"
                    >
                        {{ quota.plan_slug === plan.slug ? 'Plano ativo' : isDemo ? 'Bloqueado (demo)' : 'Selecionar' }}
                    </button>
                </div>
            </div>

            <!-- Lifetime Storage Add-on -->
            <div class="rounded-2xl bg-surface-container-lowest border border-outline-variant/70 p-6 space-y-5">
                <div>
                    <h2 class="font-display font-semibold text-lg">Adicionar Espaço Vitalício (Pagamento Único)</h2>
                    <p class="text-xs text-on-surface-variant">
                        O espaço vitalício soma permanentemente à sua conta, mesmo se você voltar ao plano gratuito.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="preset in lifetimePresets"
                        :key="preset.megabytes"
                        type="button"
                        class="px-3 py-1.5 rounded-lg text-xs font-mono font-semibold border transition"
                        :class="
                            customMb === preset.megabytes
                                ? 'bg-primary text-on-primary border-primary'
                                : 'bg-surface-container-low text-on-surface border-outline-variant hover:bg-surface-container'
                        "
                        @click="customMb = preset.megabytes"
                    >
                        {{ preset.megabytes < 1024 ? `${preset.megabytes} MB` : `${preset.gigabytes} GB` }}
                    </button>
                </div>

                <div
                    class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pt-2 border-t border-outline-variant/50"
                >
                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-on-surface-variant">{{ t('home.customValue') }}</label>
                        <input
                            v-model.number="customMb"
                            type="number"
                            :min="lifetimeConfig.min_mb"
                            step="500"
                            class="w-48 rounded-lg border border-outline-variant bg-surface px-3 py-2 text-sm font-mono tabular-nums"
                        />
                    </div>

                    <div class="flex items-center gap-4">
                        <div class="text-right">
                            <div class="text-xs text-secondary font-semibold">
                                {{
                                    activeQuote.discountPercent > 0
                                        ? `${activeQuote.discountPercent}% OFF`
                                        : t('home.noDiscount')
                                }}
                            </div>
                            <div class="font-display text-2xl font-bold tabular-nums">
                                {{ formatCurrency(activeQuote.totalCents, locale) }}
                            </div>
                        </div>
                        <button
                            type="button"
                            :disabled="isDemo"
                            class="px-5 py-2.5 rounded-xl bg-secondary text-on-secondary text-sm font-semibold hover:opacity-90 transition disabled:opacity-50 disabled:cursor-not-allowed"
                            @click="purchaseLifetime"
                        >
                            {{ isDemo ? 'Bloqueado (demo)' : `Confirmar compra (+${activeQuote.gigabytes} GB)` }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Lifetime Purchase History -->
            <div
                v-if="lifetimeHistory.length"
                class="rounded-2xl bg-surface-container-lowest border border-outline-variant/70 p-6 space-y-3"
            >
                <h3 class="font-display font-semibold text-base">Histórico de Espaço Vitalício</h3>
                <div class="divide-y divide-outline-variant/40 text-xs">
                    <div
                        v-for="entry in lifetimeHistory"
                        :key="entry.id"
                        class="py-2.5 flex items-center justify-between"
                    >
                        <div>
                            <span class="font-mono font-semibold text-primary">
                                +{{ formatBytes(entry.bytes_added, locale) }}
                            </span>
                            <span class="text-on-surface-variant ml-2">
                                {{ entry.source === 'admin_grant' ? 'Concedido pelo Admin' : 'Checkout' }}
                            </span>
                        </div>
                        <div class="font-mono text-on-surface-variant tabular-nums">
                            {{ formatCurrency(entry.total_price_cents, locale) }} •
                            {{ formatDate(entry.created_at, locale) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </DriveLayout>
</template>
