<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import PublicLayout from '@/layouts/PublicLayout.vue';

const props = defineProps<{
    status: number;
}>();

const { t } = useI18n();

const knownStatuses = [403, 404, 419, 429, 500, 503];

const messageKey = computed(() => (knownStatuses.includes(props.status) ? String(props.status) : 'default'));

const iconMeta = computed(() => {
    switch (props.status) {
        case 403:
            return { icon: 'mdi:shield-lock-outline', classes: 'bg-error-container/70 text-error' };
        case 404:
            return { icon: 'mdi:file-search-outline', classes: 'bg-surface-variant text-primary' };
        case 419:
            return { icon: 'mdi:clock-alert-outline', classes: 'bg-tertiary-container/20 text-tertiary' };
        case 429:
            return { icon: 'mdi:speedometer', classes: 'bg-tertiary-container/20 text-tertiary' };
        case 503:
            return { icon: 'mdi:wrench-outline', classes: 'bg-surface-variant text-primary' };
        default:
            return { icon: 'mdi:alert-octagon-outline', classes: 'bg-error-container/70 text-error' };
    }
});

function goBack() {
    window.history.back();
}
</script>

<template>
    <PublicLayout>
        <div class="max-w-2xl mx-auto px-4 sm:px-6 py-20 flex flex-col items-center text-center gap-6">
            <div class="w-16 h-16 rounded-md flex items-center justify-center" :class="iconMeta.classes">
                <iconify-icon :icon="iconMeta.icon" class="text-4xl"></iconify-icon>
            </div>

            <div class="space-y-2">
                <div class="font-mono text-sm font-semibold text-primary tracking-wider tabular-nums">
                    HTTP {{ status }}
                </div>
                <h1 class="font-display text-3xl sm:text-4xl font-bold tracking-tight text-on-surface">
                    {{ t(`errors.${messageKey}.title`) }}
                </h1>
                <p class="text-sm sm:text-base text-on-surface-variant max-w-md mx-auto leading-relaxed">
                    {{ t(`errors.${messageKey}.description`) }}
                </p>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                <Link
                    :href="route('drive.index')"
                    class="inline-flex items-center gap-2 px-6 py-3 rounded-md bg-primary text-on-primary text-sm font-semibold shadow-sm hover:bg-primary-container transition"
                >
                    <iconify-icon icon="mdi:folder-open" class="text-lg"></iconify-icon>
                    {{ t('errors.goToDrive') }}
                </Link>

                <Link
                    :href="route('home')"
                    class="inline-flex items-center gap-2 px-5 py-3 rounded-md bg-surface-container-lowest border border-outline-variant/50 text-on-surface text-sm font-semibold hover:bg-surface-container-low transition"
                >
                    <iconify-icon icon="mdi:home-outline" class="text-lg"></iconify-icon>
                    {{ t('errors.goHome') }}
                </Link>

                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 px-4 py-3 rounded-md text-sm font-medium text-on-surface-variant hover:text-on-surface hover:bg-surface-container-low transition"
                    @click="goBack"
                >
                    <iconify-icon icon="mdi:arrow-left" class="text-base"></iconify-icon>
                    {{ t('errors.goBack') }}
                </button>
            </div>
        </div>
    </PublicLayout>
</template>
