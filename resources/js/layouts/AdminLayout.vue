<script setup lang="ts">
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import LanguageSwitcher from '@/components/common/LanguageSwitcher.vue';
import ThemeToggle from '@/components/common/ThemeToggle.vue';
import { useUiPreferences } from '@/composables/useUiPreferences';
import type { PageProps } from '@/types';

const page = usePage<PageProps>();
const { t } = useI18n();
const { isSidebarCollapsed, toggleSidebar } = useUiPreferences();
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
            :class="[
                'shrink-0 hidden lg:flex flex-col border-r border-outline-variant/40 bg-surface-container-low transition-all duration-150 motion-reduce:transition-none',
                {
                    'w-60 p-3 gap-4': !isSidebarCollapsed,
                    'w-14 p-2 gap-3 items-center': isSidebarCollapsed,
                },
            ]"
        >
            <div
                :class="[
                    'flex items-center w-full',
                    {
                        'justify-between px-1 py-0.5': !isSidebarCollapsed,
                        'justify-center py-0.5': isSidebarCollapsed,
                    },
                ]"
            >
                <Link :href="route('admin.dashboard')" class="flex items-center gap-2 min-w-0">
                    <div class="w-8 h-8 rounded bg-tertiary text-on-tertiary flex items-center justify-center shrink-0">
                        <iconify-icon icon="mdi:shield-crown" class="text-lg"></iconify-icon>
                    </div>
                    <div v-if="!isSidebarCollapsed" class="min-w-0">
                        <div class="font-display font-semibold text-sm leading-tight truncate">
                            {{ t('nav.admin') }}
                        </div>
                        <div class="text-[10px] text-on-surface-variant font-mono">/admin</div>
                    </div>
                </Link>

                <button
                    v-if="!isSidebarCollapsed"
                    type="button"
                    class="w-7 h-7 rounded inline-flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25"
                    :title="t('ui.collapseMenu')"
                    @click="toggleSidebar"
                >
                    <iconify-icon icon="mdi:dock-left" class="text-base"></iconify-icon>
                </button>
            </div>

            <button
                v-if="isSidebarCollapsed"
                type="button"
                class="w-8 h-8 rounded inline-flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25"
                :title="t('ui.expandMenu')"
                @click="toggleSidebar"
            >
                <iconify-icon icon="mdi:dock-right" class="text-base"></iconify-icon>
            </button>

            <nav class="flex flex-col gap-0.5 w-full text-xs font-medium">
                <Link
                    :href="route('admin.dashboard')"
                    :title="t('nav.adminDashboard')"
                    :class="[
                        'flex items-center rounded transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                        {
                            'gap-2.5 px-2.5 py-2': !isSidebarCollapsed,
                            'justify-center w-9 h-9 mx-auto': isSidebarCollapsed,
                            'bg-surface-container-lowest text-primary font-semibold shadow-xs':
                                isCurrent('admin.dashboard'),
                            'text-on-surface-variant hover:bg-surface-container hover:text-on-surface':
                                !isCurrent('admin.dashboard'),
                        },
                    ]"
                >
                    <iconify-icon icon="mdi:view-dashboard-outline" class="text-base shrink-0"></iconify-icon>
                    <span v-if="!isSidebarCollapsed">{{ t('nav.adminDashboard') }}</span>
                </Link>
                <Link
                    :href="route('admin.users.index')"
                    :title="t('nav.adminUsers')"
                    :class="[
                        'flex items-center rounded transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                        {
                            'gap-2.5 px-2.5 py-2': !isSidebarCollapsed,
                            'justify-center w-9 h-9 mx-auto': isSidebarCollapsed,
                            'bg-surface-container-lowest text-primary font-semibold shadow-xs':
                                isCurrent('admin.users.*'),
                            'text-on-surface-variant hover:bg-surface-container hover:text-on-surface':
                                !isCurrent('admin.users.*'),
                        },
                    ]"
                >
                    <iconify-icon icon="mdi:account-cog-outline" class="text-base shrink-0"></iconify-icon>
                    <span v-if="!isSidebarCollapsed">{{ t('nav.adminUsers') }}</span>
                </Link>
                <Link
                    :href="route('admin.plans.index')"
                    :title="t('nav.adminPlans')"
                    :class="[
                        'flex items-center rounded transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                        {
                            'gap-2.5 px-2.5 py-2': !isSidebarCollapsed,
                            'justify-center w-9 h-9 mx-auto': isSidebarCollapsed,
                            'bg-surface-container-lowest text-primary font-semibold shadow-xs':
                                isCurrent('admin.plans.*'),
                            'text-on-surface-variant hover:bg-surface-container hover:text-on-surface':
                                !isCurrent('admin.plans.*'),
                        },
                    ]"
                >
                    <iconify-icon icon="mdi:layers-outline" class="text-base shrink-0"></iconify-icon>
                    <span v-if="!isSidebarCollapsed">{{ t('nav.adminPlans') }}</span>
                </Link>
                <Link
                    :href="route('admin.reports.index')"
                    :title="t('nav.adminReports')"
                    :class="[
                        'flex items-center rounded transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                        {
                            'gap-2.5 px-2.5 py-2': !isSidebarCollapsed,
                            'justify-center w-9 h-9 mx-auto': isSidebarCollapsed,
                            'bg-surface-container-lowest text-primary font-semibold shadow-xs':
                                isCurrent('admin.reports.*'),
                            'text-on-surface-variant hover:bg-surface-container hover:text-on-surface':
                                !isCurrent('admin.reports.*'),
                        },
                    ]"
                >
                    <iconify-icon icon="mdi:alert-octagon-outline" class="text-base shrink-0"></iconify-icon>
                    <span v-if="!isSidebarCollapsed">{{ t('nav.adminReports') }}</span>
                </Link>
                <Link
                    :href="route('admin.virus-scans.index')"
                    :title="t('nav.adminVirusScans')"
                    :class="[
                        'flex items-center rounded transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                        {
                            'gap-2.5 px-2.5 py-2': !isSidebarCollapsed,
                            'justify-center w-9 h-9 mx-auto': isSidebarCollapsed,
                            'bg-surface-container-lowest text-primary font-semibold shadow-xs':
                                isCurrent('admin.virus-scans.*'),
                            'text-on-surface-variant hover:bg-surface-container hover:text-on-surface':
                                !isCurrent('admin.virus-scans.*'),
                        },
                    ]"
                >
                    <iconify-icon icon="mdi:bug-check-outline" class="text-base shrink-0"></iconify-icon>
                    <span v-if="!isSidebarCollapsed">{{ t('nav.adminVirusScans') }}</span>
                </Link>
            </nav>

            <div class="mt-auto w-full space-y-2">
                <Link
                    :href="route('drive.index')"
                    :title="t('nav.myDrive')"
                    :class="[
                        'flex items-center justify-center rounded border border-outline-variant/50 bg-surface-container-lowest text-xs font-semibold hover:bg-surface-container transition-colors duration-150',
                        {
                            'gap-2 w-full py-1.5 px-3': !isSidebarCollapsed,
                            'w-9 h-9 mx-auto': isSidebarCollapsed,
                        },
                    ]"
                >
                    <iconify-icon icon="mdi:folder-open" class="text-base text-primary shrink-0"></iconify-icon>
                    <span v-if="!isSidebarCollapsed">{{ t('nav.myDrive') }}</span>
                </Link>
            </div>
        </aside>

        <div class="flex-1 min-w-0 flex flex-col">
            <header
                class="sticky top-0 z-20 h-14 px-4 sm:px-5 border-b border-outline-variant/40 bg-surface-container-lowest/90 backdrop-blur-md flex items-center justify-between gap-3"
            >
                <div class="font-display font-semibold text-sm text-on-surface">
                    <slot name="title">{{ t('nav.admin') }}</slot>
                </div>
                <div class="flex items-center gap-2">
                    <ThemeToggle />
                    <LanguageSwitcher />
                    <button
                        type="button"
                        class="w-8 h-8 rounded inline-flex items-center justify-center text-on-surface-variant hover:text-error hover:bg-error-container/40 transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-error/25"
                        :title="t('nav.logout')"
                        @click="logout"
                    >
                        <iconify-icon icon="mdi:logout" class="text-base"></iconify-icon>
                    </button>
                </div>
            </header>

            <div v-if="flash.success || flash.error" class="px-4 sm:px-5 pt-3">
                <div
                    v-if="flash.success"
                    class="flex items-center gap-2 px-3.5 py-2 rounded bg-secondary-container/50 text-on-secondary-container text-xs font-medium"
                >
                    <iconify-icon icon="mdi:check-circle" class="text-base"></iconify-icon>
                    {{ flash.success }}
                </div>
                <div
                    v-if="flash.error"
                    class="flex items-center gap-2 px-3.5 py-2 rounded bg-error-container/60 text-on-error-container text-xs font-medium"
                >
                    <iconify-icon icon="mdi:alert-circle" class="text-base"></iconify-icon>
                    {{ flash.error }}
                </div>
            </div>

            <main class="flex-1 p-4 sm:p-5">
                <slot />
            </main>
        </div>
    </div>
</template>
