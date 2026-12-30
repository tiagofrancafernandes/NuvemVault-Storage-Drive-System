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
        class="inline-flex items-center rounded-lg border border-outline-variant bg-surface-container-low p-0.5 text-xs font-medium"
        role="group"
        aria-label="Language"
    >
        <button
            type="button"
            class="px-2 py-1 rounded-md transition"
            :class="
                currentLocale === 'pt-BR'
                    ? 'bg-surface-container-lowest text-primary shadow-sm'
                    : 'text-on-surface-variant hover:text-on-surface'
            "
            @click="switchLocale('pt-BR')"
        >
            pt-BR
        </button>
        <button
            type="button"
            class="px-2 py-1 rounded-md transition"
            :class="
                currentLocale === 'en-US'
                    ? 'bg-surface-container-lowest text-primary shadow-sm'
                    : 'text-on-surface-variant hover:text-on-surface'
            "
            @click="switchLocale('en-US')"
        >
            en-US
        </button>
    </div>
</template>
