<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LifetimeQuote, PageProps, Plan } from '@/types';
import { formatBytes, formatCurrency } from '@/utils/format';

const props = defineProps<{
    plans: Plan[];
    lifetimePresets: LifetimeQuote[];
    lifetimeConfig: {
        price_per_gb_cents: number;
        min_mb: number;
        discount_tiers: Array<{ min_gb: number; discount_percent: number }>;
    };
}>();

const page = usePage<PageProps>();
const { t } = useI18n();
const locale = computed(() => page.props.locale || 'pt-BR');

const customMb = ref(15360); // Default 15 GB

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

function selectPreset(mb: number) {
    customMb.value = mb;
}

function presetLabel(mb: number): string {
    if (mb < 1024) return `${mb} MB`;
    const gb = mb / 1024;
    return `${gb % 1 === 0 ? gb : gb.toFixed(1).replace('.', locale.value === 'pt-BR' ? ',' : '.')} GB`;
}
</script>

<template>
    <PublicLayout>
        <!-- Hero Section -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 pt-16 pb-20">
            <div class="max-w-3xl space-y-6">
                <div
                    class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-surface-container-low border border-outline-variant/50 text-xs font-semibold text-primary"
                >
                    <iconify-icon icon="mdi:shield-check" class="text-sm text-secondary"></iconify-icon>
                    {{ t('home.badge') }}
                </div>

                <h1 class="font-display text-4xl sm:text-5xl font-bold tracking-tight text-on-surface leading-tight">
                    {{ t('home.title') }}
                </h1>

                <p class="text-base sm:text-lg text-on-surface-variant leading-relaxed">
                    {{ t('home.subtitle') }}
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <Link
                        :href="route('register')"
                        class="inline-flex items-center gap-2 px-6 py-3 rounded-md bg-primary text-on-primary font-semibold text-sm shadow-sm hover:bg-primary-container transition"
                    >
                        <iconify-icon icon="mdi:rocket-launch-outline" class="text-lg"></iconify-icon>
                        {{ t('home.ctaPrimary') }}
                    </Link>
                    <a
                        href="#plans"
                        class="inline-flex items-center gap-2 px-6 py-3 rounded-md bg-surface-container-lowest border border-outline-variant/50 text-on-surface font-semibold text-sm hover:bg-surface-container-low transition"
                    >
                        {{ t('home.ctaSecondary') }}
                    </a>
                </div>
            </div>

            <!-- Feature Highlights -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mt-14">
                <div class="p-4 rounded-md bg-surface-container-lowest border border-outline-variant/40 space-y-2">
                    <iconify-icon
                        icon="mdi:file-document-multiple-outline"
                        class="text-2xl text-primary"
                    ></iconify-icon>
                    <h3 class="font-display font-semibold text-sm">Previews Office & Mídia</h3>
                    <p class="text-xs text-on-surface-variant">
                        DOCX, XLSX, PPTX, PDF, imagens e vídeos com HTTP 206 streaming.
                    </p>
                </div>
                <div class="p-4 rounded-md bg-surface-container-lowest border border-outline-variant/40 space-y-2">
                    <iconify-icon icon="mdi:account-group-outline" class="text-2xl text-secondary"></iconify-icon>
                    <h3 class="font-display font-semibold text-sm">Teams (GitHub-style)</h3>
                    <p class="text-xs text-on-surface-variant">
                        Adicione ou remova membros sem precisar reconvidar pasta por pasta.
                    </p>
                </div>
                <div class="p-4 rounded-md bg-surface-container-lowest border border-outline-variant/40 space-y-2">
                    <iconify-icon icon="mdi:link-variant" class="text-2xl text-primary"></iconify-icon>
                    <h3 class="font-display font-semibold text-sm">Links Simbólicos</h3>
                    <p class="text-xs text-on-surface-variant">Atalhos entre pastas sem consumir cota duplicada.</p>
                </div>
                <div class="p-4 rounded-md bg-surface-container-lowest border border-outline-variant/40 space-y-2">
                    <iconify-icon icon="mdi:bug-check-outline" class="text-2xl text-tertiary"></iconify-icon>
                    <h3 class="font-display font-semibold text-sm">ClamAV & Moderação</h3>
                    <p class="text-xs text-on-surface-variant">
                        Varredura antivírus por arquivo/pasta e fila de denúncias.
                    </p>
                </div>
            </div>
        </section>

        <!-- Plans Section -->
        <section id="plans" class="max-w-7xl mx-auto px-4 sm:px-6 py-16 border-t border-outline-variant/40">
            <div class="text-center max-w-2xl mx-auto space-y-2 mb-12">
                <h2 class="font-display text-3xl font-bold tracking-tight">{{ t('home.plansTitle') }}</h2>
                <p class="text-sm text-on-surface-variant">{{ t('home.plansSubtitle') }}</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5">
                <div
                    v-for="plan in plans"
                    :key="plan.id"
                    class="rounded-md p-6 flex flex-col gap-5 border transition"
                    :class="
                        plan.is_featured
                            ? 'bg-surface-container-lowest border-primary ring-1 ring-primary/15 shadow-sm'
                            : 'bg-surface-container-lowest border-outline-variant/45'
                    "
                >
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-display font-semibold text-base">
                                {{ locale === 'pt-BR' ? plan.name_pt : plan.name_en }}
                            </span>
                            <span
                                v-if="plan.is_featured"
                                class="px-2 py-0.5 rounded-full bg-primary text-on-primary text-[10px] font-semibold"
                            >
                                {{ t('home.featured') }}
                            </span>
                        </div>

                        <div class="flex items-baseline gap-1">
                            <span class="font-display text-3xl font-bold tabular-nums">
                                {{ formatCurrency(plan.monthly_price_cents, locale, plan.currency) }}
                            </span>
                            <span class="text-xs text-on-surface-variant">{{ t('home.perMonth') }}</span>
                        </div>

                        <p class="font-mono text-xs text-primary font-semibold tabular-nums">
                            {{ formatBytes(plan.storage_bytes, locale) }}
                        </p>
                    </div>

                    <ul class="space-y-2 text-xs text-on-surface-variant flex-1">
                        <li
                            v-for="(feat, i) in locale === 'pt-BR' ? plan.features_pt : plan.features_en"
                            :key="i"
                            class="flex items-start gap-2"
                        >
                            <iconify-icon
                                icon="mdi:check-circle"
                                class="text-secondary text-sm shrink-0 mt-0.5"
                            ></iconify-icon>
                            <span>{{ feat }}</span>
                        </li>
                    </ul>

                    <Link
                        :href="route('register', { plan: plan.slug })"
                        class="w-full py-2.5 px-4 rounded-md text-center text-sm font-semibold transition"
                        :class="
                            plan.is_featured
                                ? 'bg-primary text-on-primary hover:bg-primary-container'
                                : 'bg-surface-container-low text-on-surface hover:bg-surface-container'
                        "
                    >
                        {{ t('home.choosePlan') }}
                    </Link>
                </div>
            </div>
        </section>

        <!-- Lifetime Storage Calculator -->
        <section id="lifetime" class="max-w-7xl mx-auto px-4 sm:px-6 py-16 border-t border-outline-variant/40">
            <div class="rounded-md bg-surface-container-lowest border border-outline-variant/45 p-6 sm:p-10 space-y-8">
                <div class="max-w-2xl space-y-2">
                    <h2 class="font-display text-2xl sm:text-3xl font-bold tracking-tight">
                        {{ t('home.calcTitle') }}
                    </h2>
                    <p class="text-sm text-on-surface-variant">{{ t('home.calcSubtitle') }}</p>
                </div>

                <!-- Discount Tiers -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="p-3 rounded-md bg-surface-container-low border border-outline-variant/40">
                        <div class="font-mono text-xs text-on-surface-variant">5 GB – 14 GB</div>
                        <div class="font-semibold text-sm text-secondary">10% OFF</div>
                    </div>
                    <div class="p-3 rounded-md bg-surface-container-low border border-outline-variant/40">
                        <div class="font-mono text-xs text-on-surface-variant">15 GB – 29 GB</div>
                        <div class="font-semibold text-sm text-secondary">20% OFF</div>
                    </div>
                    <div class="p-3 rounded-md bg-surface-container-low border border-outline-variant/40">
                        <div class="font-mono text-xs text-on-surface-variant">30 GB – 49 GB</div>
                        <div class="font-semibold text-sm text-secondary">25% OFF</div>
                    </div>
                    <div class="p-3 rounded-md bg-surface-container-low border border-primary/40">
                        <div class="font-mono text-xs text-on-surface-variant">50 GB+</div>
                        <div class="font-semibold text-sm text-primary">35% OFF</div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                    <div class="lg:col-span-2 space-y-4">
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="preset in lifetimePresets"
                                :key="preset.megabytes"
                                type="button"
                                class="px-3.5 py-2 rounded text-xs font-mono font-semibold border transition"
                                :class="
                                    customMb === preset.megabytes
                                        ? 'bg-primary text-on-primary border-primary'
                                        : 'bg-surface-container-low text-on-surface border-outline-variant/50 hover:bg-surface-container'
                                "
                                @click="selectPreset(preset.megabytes)"
                            >
                                {{ presetLabel(preset.megabytes) }}
                            </button>
                        </div>

                        <div class="max-w-xs space-y-1.5">
                            <label class="text-xs font-semibold text-on-surface-variant">
                                {{ t('home.customValue') }}
                            </label>
                            <input
                                v-model.number="customMb"
                                type="number"
                                :min="lifetimeConfig.min_mb"
                                step="500"
                                class="w-full rounded border border-outline-variant/50 bg-surface px-3 py-2 text-sm font-mono tabular-nums focus:outline-none focus:ring-1 focus:ring-primary/25"
                            />
                        </div>
                    </div>

                    <div class="rounded-md bg-surface-container-low border border-outline-variant/45 p-5 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-lg font-bold text-primary tabular-nums">
                                +{{ activeQuote.gigabytes }} GB
                            </span>
                            <span
                                class="px-2 py-0.5 rounded-md text-xs font-semibold"
                                :class="
                                    activeQuote.discountPercent > 0
                                        ? 'bg-secondary-container text-on-secondary-container'
                                        : 'bg-surface-container-high text-on-surface-variant'
                                "
                            >
                                {{
                                    activeQuote.discountPercent > 0
                                        ? t('home.discountLabel', { pct: activeQuote.discountPercent })
                                        : t('home.noDiscount')
                                }}
                            </span>
                        </div>

                        <div class="flex justify-between text-xs text-on-surface-variant">
                            <span>{{ t('home.subtotal') }}</span>
                            <span class="font-mono line-through tabular-nums">
                                {{ formatCurrency(activeQuote.subtotalCents, locale) }}
                            </span>
                        </div>

                        <div class="flex justify-between items-baseline border-t border-outline-variant/40 pt-3">
                            <span class="text-sm font-semibold">{{ t('home.finalPrice') }}</span>
                            <span class="font-display text-2xl font-bold text-on-surface tabular-nums">
                                {{ formatCurrency(activeQuote.totalCents, locale) }}
                            </span>
                        </div>

                        <Link
                            :href="route('drive.billing.index')"
                            class="flex items-center justify-center gap-2 w-full py-2.5 rounded-md bg-primary text-on-primary text-sm font-semibold hover:bg-primary-container transition"
                        >
                            {{ t('home.buyLifetime') }}
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
