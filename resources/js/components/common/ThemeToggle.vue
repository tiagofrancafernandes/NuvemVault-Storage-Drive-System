<script setup lang="ts">
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useUiPreferences } from '@/composables/useUiPreferences';
import type { PageProps } from '@/types';

const page = usePage<PageProps>();
const { t } = useI18n();
const { persistThemePreference } = useUiPreferences();
const isDark = computed(() => page.props.theme === 'dark');

function toggleTheme() {
    const next = isDark.value ? 'light' : 'dark';
    document.documentElement.classList.toggle('dark', next === 'dark');
    persistThemePreference(next);
    router.post(route('theme.update'), { theme: next }, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <button
        type="button"
        class="inline-flex items-center justify-center w-8 h-8 rounded bg-surface-container-low text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition-all duration-150 active:scale-[0.98] focus:outline-none focus:ring-1 focus:ring-primary/25"
        :title="isDark ? t('ui.lightMode') : t('ui.darkMode')"
        @click="toggleTheme"
    >
        <iconify-icon :icon="isDark ? 'mdi:weather-sunny' : 'mdi:weather-night'" class="text-base"></iconify-icon>
    </button>
</template>
