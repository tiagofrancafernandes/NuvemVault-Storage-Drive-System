<script setup lang="ts">
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import type { Locale, PageProps } from '@/types';

const page = usePage<PageProps>();
const currentLocale = computed<Locale>(() => page.props.locale || 'pt-BR');

function switchLocale(locale: Locale) {
    if (locale === currentLocale.value) return;
    router.post(route('locale.update'), { locale }, { preserveScroll: true });
}
</script>

<template>
    <div
        class="inline-flex items-center rounded bg-surface-container-low p-0.5 text-[11px] font-semibold"
        role="group"
        aria-label="Language"
    >
        <button
            type="button"
            :class="[
                'px-2 py-1 rounded-sm transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                {
                    'bg-surface-container-lowest text-primary shadow-xs': currentLocale === 'pt-BR',
                    'text-on-surface-variant hover:text-on-surface': currentLocale !== 'pt-BR',
                },
            ]"
            @click="switchLocale('pt-BR')"
        >
            pt-BR
        </button>
        <button
            type="button"
            :class="[
                'px-2 py-1 rounded-sm transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                {
                    'bg-surface-container-lowest text-primary shadow-xs': currentLocale === 'en-US',
                    'text-on-surface-variant hover:text-on-surface': currentLocale !== 'en-US',
                },
            ]"
            @click="switchLocale('en-US')"
        >
            en-US
        </button>
    </div>
</template>
