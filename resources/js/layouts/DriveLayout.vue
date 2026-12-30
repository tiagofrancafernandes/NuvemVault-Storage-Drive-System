<script setup lang="ts">
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import LanguageSwitcher from '@/components/common/LanguageSwitcher.vue';
import ThemeToggle from '@/components/common/ThemeToggle.vue';
import QuotaBar from '@/components/common/QuotaBar.vue';
import DemoBanner from '@/components/common/DemoBanner.vue';
import { useUiPreferences } from '@/composables/useUiPreferences';
import type { PageProps } from '@/types';

const page = usePage<PageProps>();
const { t } = useI18n();
const { isSidebarCollapsed, toggleSidebar } = useUiPreferences();
const user = computed(() => page.props.auth.user);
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
        <!-- Left Collapsible Rail -->
        <aside
            :class="[
                'shrink-0 hidden lg:flex flex-col border-r border-outline-variant/40 bg-surface-container-low transition-all duration-150 motion-reduce:transition-none',
                {
                    'w-60 p-3 gap-3': !isSidebarCollapsed,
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
                <Link :href="route('drive.index')" class="flex items-center gap-2 min-w-0">
                    <div class="w-8 h-8 rounded bg-primary text-on-primary flex items-center justify-center shrink-0">
                        <iconify-icon icon="mdi:cloud-lock" class="text-lg"></iconify-icon>
                    </div>
                    <div v-if="!isSidebarCollapsed" class="min-w-0">
                        <div class="font-display font-semibold text-sm leading-tight truncate">{{ t('brand') }}</div>
                        <div class="text-[10px] text-on-surface-variant font-mono">/drive</div>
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

            <div v-if="!isSidebarCollapsed" class="w-full">
                <slot name="sidebar-actions" />
            </div>

            <nav class="flex flex-col gap-0.5 w-full text-xs font-medium">
                <Link
                    :href="route('drive.index')"
                    :title="t('nav.myDrive')"
                    :class="[
                        'flex items-center rounded transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                        {
                            'gap-2.5 px-2.5 py-2': !isSidebarCollapsed,
                            'justify-center w-9 h-9 mx-auto': isSidebarCollapsed,
                            'bg-surface-container-lowest text-primary font-semibold shadow-xs':
                                isCurrent('drive.index') || isCurrent('drive.folder.show'),
                            'text-on-surface-variant hover:bg-surface-container hover:text-on-surface':
                                !isCurrent('drive.index') && !isCurrent('drive.folder.show'),
                        },
                    ]"
                >
                    <iconify-icon icon="mdi:folder-open" class="text-base shrink-0"></iconify-icon>
                    <span v-if="!isSidebarCollapsed" class="truncate">{{ t('nav.myDrive') }}</span>
                </Link>
                <Link
                    :href="route('drive.index', { filter: 'shared' })"
                    :title="t('nav.sharedWithMe')"
                    :class="[
                        'flex items-center rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                        {
                            'gap-2.5 px-2.5 py-2': !isSidebarCollapsed,
                            'justify-center w-9 h-9 mx-auto': isSidebarCollapsed,
                        },
                    ]"
                >
                    <iconify-icon icon="mdi:account-group-outline" class="text-base shrink-0"></iconify-icon>
                    <span v-if="!isSidebarCollapsed" class="truncate">{{ t('nav.sharedWithMe') }}</span>
                </Link>
                <Link
                    :href="route('drive.index', { filter: 'recent' })"
                    :title="t('nav.recent')"
                    :class="[
                        'flex items-center rounded text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                        {
                            'gap-2.5 px-2.5 py-2': !isSidebarCollapsed,
                            'justify-center w-9 h-9 mx-auto': isSidebarCollapsed,
                        },
                    ]"
                >
                    <iconify-icon icon="mdi:clock-outline" class="text-base shrink-0"></iconify-icon>
                    <span v-if="!isSidebarCollapsed" class="truncate">{{ t('nav.recent') }}</span>
                </Link>
                <Link
                    :href="route('drive.teams.index')"
                    :title="t('nav.teams')"
                    :class="[
                        'flex items-center rounded transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                        {
                            'gap-2.5 px-2.5 py-2': !isSidebarCollapsed,
                            'justify-center w-9 h-9 mx-auto': isSidebarCollapsed,
                            'bg-surface-container-lowest text-primary font-semibold shadow-xs':
                                isCurrent('drive.teams.*'),
                            'text-on-surface-variant hover:bg-surface-container hover:text-on-surface':
                                !isCurrent('drive.teams.*'),
                        },
                    ]"
                >
                    <iconify-icon icon="mdi:account-multiple-outline" class="text-base shrink-0"></iconify-icon>
                    <span v-if="!isSidebarCollapsed" class="truncate">{{ t('nav.teams') }}</span>
                </Link>
                <Link
                    :href="route('drive.billing.index')"
                    :title="t('nav.billing')"
                    :class="[
                        'flex items-center rounded transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                        {
                            'gap-2.5 px-2.5 py-2': !isSidebarCollapsed,
                            'justify-center w-9 h-9 mx-auto': isSidebarCollapsed,
                            'bg-surface-container-lowest text-primary font-semibold shadow-xs':
                                isCurrent('drive.billing.*'),
                            'text-on-surface-variant hover:bg-surface-container hover:text-on-surface':
                                !isCurrent('drive.billing.*'),
                        },
                    ]"
                >
                    <iconify-icon icon="mdi:credit-card-outline" class="text-base shrink-0"></iconify-icon>
                    <span v-if="!isSidebarCollapsed" class="truncate">{{ t('nav.billing') }}</span>
                </Link>
                <Link
                    :href="route('drive.trash.index')"
                    :title="t('nav.trash')"
                    :class="[
                        'flex items-center rounded transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                        {
                            'gap-2.5 px-2.5 py-2': !isSidebarCollapsed,
                            'justify-center w-9 h-9 mx-auto': isSidebarCollapsed,
                            'bg-surface-container-lowest text-primary font-semibold shadow-xs':
                                isCurrent('drive.trash.*'),
                            'text-on-surface-variant hover:bg-surface-container hover:text-on-surface':
                                !isCurrent('drive.trash.*'),
                        },
                    ]"
                >
                    <iconify-icon icon="mdi:delete-outline" class="text-base shrink-0"></iconify-icon>
                    <span v-if="!isSidebarCollapsed" class="truncate">{{ t('nav.trash') }}</span>
                </Link>
            </nav>

            <div class="mt-auto w-full space-y-2">
                <QuotaBar v-if="!isSidebarCollapsed" />
                <Link
                    v-else
                    :href="route('drive.billing.index')"
                    :title="t('drive.upgradeSpace')"
                    class="flex items-center justify-center w-9 h-9 mx-auto rounded bg-surface-container-lowest text-primary hover:bg-surface-container transition-colors duration-150"
                >
                    <iconify-icon icon="mdi:database-outline" class="text-base"></iconify-icon>
                </Link>

                <Link
                    v-if="user?.is_superadmin"
                    :href="route('admin.dashboard')"
                    :title="t('nav.admin')"
                    :class="[
                        'flex items-center justify-center rounded bg-surface-container-lowest text-xs font-semibold text-on-surface hover:bg-surface-container transition-colors duration-150 border border-outline-variant/50',
                        {
                            'gap-2 w-full py-1.5 px-3': !isSidebarCollapsed,
                            'w-9 h-9 mx-auto': isSidebarCollapsed,
                        },
                    ]"
                >
                    <iconify-icon
                        icon="mdi:shield-crown-outline"
                        class="text-base text-primary shrink-0"
                    ></iconify-icon>
                    <span v-if="!isSidebarCollapsed">{{ t('nav.admin') }}</span>
                </Link>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex-1 min-w-0 flex flex-col">
            <header
                class="sticky top-0 z-20 h-14 px-4 sm:px-5 border-b border-outline-variant/40 bg-surface-container-lowest/90 backdrop-blur-md flex items-center justify-between gap-3"
            >
                <div class="flex-1 min-w-0 flex items-center gap-2.5">
                    <slot name="header-left" />
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <slot name="header-right" />
                    <ThemeToggle />
                    <LanguageSwitcher />

                    <div class="hidden sm:flex items-center gap-2 pl-2 border-l border-outline-variant/40">
                        <div
                            class="w-7 h-7 rounded-full bg-primary/10 text-primary flex items-center justify-center font-semibold text-[11px]"
                        >
                            {{ user?.name?.slice(0, 2).toUpperCase() }}
                        </div>
                        <div class="text-[11px] leading-tight max-w-[130px] truncate">
                            <div class="font-semibold text-on-surface truncate">{{ user?.name }}</div>
                            <div class="text-on-surface-variant truncate">{{ user?.email }}</div>
                        </div>
                    </div>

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

            <DemoBanner />

            <!-- Flash Messages -->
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
