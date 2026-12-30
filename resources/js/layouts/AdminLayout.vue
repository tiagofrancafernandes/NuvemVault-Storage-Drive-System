<script setup lang="ts">
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import LanguageSwitcher from '@/components/common/LanguageSwitcher.vue';
import ThemeToggle from '@/components/common/ThemeToggle.vue';
import type { PageProps } from '@/types';

const page = usePage<PageProps>();
const { t } = useI18n();
const flash = computed(() => page.props.flash);

function isCurrent(pattern: string): boolean {
    return route().current(pattern);
}

function logout() {
    router.post(route('logout'));
}
</script>

<template>
    <div class="min-h-screen flex bg-surface text-on-surface">
        <aside
            class="w-64 shrink-0 hidden lg:flex flex-col border-r border-outline-variant/60 bg-surface-container-low p-4 gap-5"
        >
            <Link :href="route('admin.dashboard')" class="flex items-center gap-2.5 px-2 py-1">
                <div class="w-9 h-9 rounded-lg bg-tertiary text-on-tertiary flex items-center justify-center shadow-sm">
                    <iconify-icon icon="mdi:shield-crown" class="text-xl"></iconify-icon>
                </div>
                <div>
                    <div class="font-display font-bold text-base leading-tight">{{ t('nav.admin') }}</div>
                    <div class="text-[11px] text-on-surface-variant font-mono">/admin</div>
                </div>
            </Link>

            <nav class="flex flex-col gap-1 text-sm font-medium">
                <Link
                    :href="route('admin.dashboard')"
                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition"
                    :class="
                        isCurrent('admin.dashboard')
                            ? 'bg-surface-container-lowest text-primary shadow-sm font-semibold'
                            : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface'
                    "
                >
                    <iconify-icon icon="mdi:view-dashboard-outline" class="text-lg"></iconify-icon>
                    {{ t('nav.adminDashboard') }}
                </Link>
                <Link
                    :href="route('admin.users.index')"
                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition"
                    :class="
                        isCurrent('admin.users.*')
                            ? 'bg-surface-container-lowest text-primary shadow-sm font-semibold'
                            : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface'
                    "
                >
                    <iconify-icon icon="mdi:account-cog-outline" class="text-lg"></iconify-icon>
                    {{ t('nav.adminUsers') }}
                </Link>
                <Link
                    :href="route('admin.plans.index')"
                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition"
                    :class="
                        isCurrent('admin.plans.*')
                            ? 'bg-surface-container-lowest text-primary shadow-sm font-semibold'
                            : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface'
                    "
                >
                    <iconify-icon icon="mdi:layers-outline" class="text-lg"></iconify-icon>
                    {{ t('nav.adminPlans') }}
                </Link>
                <Link
                    :href="route('admin.reports.index')"
                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition"
                    :class="
                        isCurrent('admin.reports.*')
                            ? 'bg-surface-container-lowest text-primary shadow-sm font-semibold'
                            : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface'
                    "
                >
                    <iconify-icon icon="mdi:alert-octagon-outline" class="text-lg"></iconify-icon>
                    {{ t('nav.adminReports') }}
                </Link>
                <Link
                    :href="route('admin.virus-scans.index')"
                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition"
                    :class="
                        isCurrent('admin.virus-scans.*')
                            ? 'bg-surface-container-lowest text-primary shadow-sm font-semibold'
                            : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface'
                    "
                >
                    <iconify-icon icon="mdi:bug-check-outline" class="text-lg"></iconify-icon>
                    {{ t('nav.adminVirusScans') }}
                </Link>
            </nav>

            <div class="mt-auto space-y-2">
                <Link
                    :href="route('drive.index')"
                    class="flex items-center justify-center gap-2 w-full py-2 px-3 rounded-lg border border-outline-variant bg-surface-container-lowest text-xs font-semibold hover:bg-surface-container transition"
                >
                    <iconify-icon icon="mdi:folder-open" class="text-base text-primary"></iconify-icon>
                    {{ t('nav.myDrive') }}
                </Link>
            </div>
        </aside>

        <div class="flex-1 min-w-0 flex flex-col">
            <header
                class="sticky top-0 z-20 h-16 px-4 sm:px-6 border-b border-outline-variant/60 bg-surface-container-lowest/90 backdrop-blur-md flex items-center justify-between gap-4"
            >
                <div class="font-display font-semibold text-base text-on-surface">
                    <slot name="title">{{ t('nav.admin') }}</slot>
                </div>
                <div class="flex items-center gap-2.5">
                    <ThemeToggle />
                    <LanguageSwitcher />
                    <button
                        type="button"
                        class="p-2 rounded-lg text-on-surface-variant hover:text-error hover:bg-error-container/40 transition"
                        :title="t('nav.logout')"
                        @click="logout"
                    >
                        <iconify-icon icon="mdi:logout" class="text-lg"></iconify-icon>
                    </button>
                </div>
            </header>

            <div v-if="flash.success || flash.error" class="px-4 sm:px-6 pt-4">
                <div
                    v-if="flash.success"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-secondary-container/50 text-on-secondary-container text-sm font-medium"
                >
                    <iconify-icon icon="mdi:check-circle" class="text-lg"></iconify-icon>
                    {{ flash.success }}
                </div>
                <div
                    v-if="flash.error"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-error-container/60 text-on-error-container text-sm font-medium"
                >
                    <iconify-icon icon="mdi:alert-circle" class="text-lg"></iconify-icon>
                    {{ flash.error }}
                </div>
            </div>

            <main class="flex-1 p-4 sm:p-6">
                <slot />
            </main>
        </div>
    </div>
</template>
