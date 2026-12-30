<script setup lang="ts">
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import type { PageProps } from '@/types';

const page = usePage<PageProps>();
const isDark = computed(() => page.props.theme === 'dark');

function toggleTheme() {
    const next = isDark.value ? 'light' : 'dark';
    document.documentElement.classList.toggle('dark', next === 'dark');
    router.post(route('theme.update'), { theme: next }, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <button
        type="button"
        class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-outline-variant bg-surface-container-low text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition"
        :title="isDark ? 'Light mode' : 'Dark mode'"
        @click="toggleTheme"
    >
        <iconify-icon :icon="isDark ? 'mdi:weather-sunny' : 'mdi:weather-night'" class="text-base"></iconify-icon>
    </button>
</template>
