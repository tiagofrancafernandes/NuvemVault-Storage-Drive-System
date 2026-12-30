<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import type { PageProps } from '@/types';
import { formatBytes } from '@/utils/format';

const page = usePage<PageProps>();
const { t } = useI18n();

const quota = computed(() => page.props.quota);
const locale = computed(() => page.props.locale || 'pt-BR');
const planName = computed(() =>
    quota.value ? (locale.value === 'pt-BR' ? quota.value.plan_name_pt : quota.value.plan_name_en) : ''
);
const barColor = computed(() => {
    const pct = quota.value?.usage_percent ?? 0;
    if (pct >= 90) return 'bg-error';
    if (pct >= 75) return 'bg-tertiary-container';
    return 'bg-primary';
});
</script>

<template>
    <div v-if="quota" class="rounded-xl bg-surface-container-lowest border border-outline-variant/60 p-3.5 space-y-2.5">
        <div class="flex items-center justify-between text-xs">
            <span class="font-semibold text-on-surface">{{ planName }}</span>
            <span class="font-mono text-on-surface-variant tabular-nums">{{ quota.usage_percent }}%</span>
        </div>

        <div class="w-full h-2 rounded-full bg-surface-container-high overflow-hidden">
            <div
                class="h-full rounded-full transition-all duration-300"
                :class="barColor"
                :style="{ width: `${Math.max(quota.usage_percent, 2)}%` }"
            ></div>
        </div>

        <p class="font-mono text-[11px] text-on-surface-variant tabular-nums">
            {{
                t('drive.quotaOf', {
                    used: formatBytes(quota.used_bytes, locale),
                    total: formatBytes(quota.total_bytes, locale),
                })
            }}
        </p>

        <div v-if="quota.lifetime_bytes > 0 || quota.courtesy_bytes > 0" class="flex flex-wrap gap-1.5 text-[10px]">
            <span
                v-if="quota.lifetime_bytes > 0"
                class="px-1.5 py-0.5 rounded bg-secondary-container/60 text-on-secondary-container font-medium tabular-nums"
            >
                +{{ formatBytes(quota.lifetime_bytes, locale) }} {{ t('drive.lifetimeQuota') }}
            </span>
            <span
                v-if="quota.courtesy_bytes > 0"
                class="px-1.5 py-0.5 rounded bg-surface-variant text-on-surface-variant font-medium tabular-nums"
            >
                +{{ formatBytes(quota.courtesy_bytes, locale) }} {{ t('drive.courtesyQuota') }}
            </span>
        </div>

        <Link
            :href="route('drive.billing.index')"
            class="flex items-center justify-center gap-1.5 w-full py-1.5 px-3 rounded-lg bg-surface-container-low hover:bg-surface-container text-primary text-xs font-semibold transition"
        >
            <iconify-icon icon="mdi:database-plus" class="text-sm"></iconify-icon>
            {{ t('drive.upgradeSpace') }}
        </Link>
    </div>
</template>
