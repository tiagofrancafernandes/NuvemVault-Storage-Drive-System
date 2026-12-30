<script setup lang="ts">
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import LanguageSwitcher from '@/components/common/LanguageSwitcher.vue';
import ThemeToggle from '@/components/common/ThemeToggle.vue';
import QuotaBar from '@/components/common/QuotaBar.vue';
import DemoBanner from '@/components/common/DemoBanner.vue';
import type { PageProps } from '@/types';

const page = usePage<PageProps>();
const { t } = useI18n();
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
        <!-- Left Rail (256px) -->
        <aside
            class="w-64 shrink-0 hidden lg:flex flex-col border-r border-outline-variant/60 bg-surface-container-low p-4 gap-4"
        >
            <Link :href="route('drive.index')" class="flex items-center gap-2.5 px-2 py-1">
                <div class="w-9 h-9 rounded-lg bg-primary text-on-primary flex items-center justify-center shadow-sm">
                    <iconify-icon icon="mdi:cloud-lock" class="text-xl"></iconify-icon>
                </div>
                <div>
                    <div class="font-display font-bold text-base leading-tight">{{ t('brand') }}</div>
                    <div class="text-[11px] text-on-surface-variant font-mono">/drive</div>
                </div>
            </Link>

            <slot name="sidebar-actions" />

            <nav class="flex flex-col gap-1 text-sm font-medium">
                <Link
                    :href="route('drive.index')"
                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition"
                    :class="
                        isCurrent('drive.index') || isCurrent('drive.folder.show')
                            ? 'bg-surface-container-lowest text-primary shadow-sm font-semibold'
                            : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface'
                    "
                >
                    <iconify-icon icon="mdi:folder-open" class="text-lg"></iconify-icon>
                    {{ t('nav.myDrive') }}
                </Link>
                <Link
                    :href="route('drive.index', { filter: 'shared' })"
                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition"
                >
                    <iconify-icon icon="mdi:account-group-outline" class="text-lg"></iconify-icon>
                    {{ t('nav.sharedWithMe') }}
                </Link>
                <Link
                    :href="route('drive.index', { filter: 'recent' })"
                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition"
                >
                    <iconify-icon icon="mdi:clock-outline" class="text-lg"></iconify-icon>
                    {{ t('nav.recent') }}
                </Link>
                <Link
                    :href="route('drive.teams.index')"
                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition"
                    :class="
                        isCurrent('drive.teams.*')
                            ? 'bg-surface-container-lowest text-primary shadow-sm font-semibold'
                            : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface'
                    "
                >
                    <iconify-icon icon="mdi:account-multiple-outline" class="text-lg"></iconify-icon>
                    {{ t('nav.teams') }}
                </Link>
                <Link
                    :href="route('drive.billing.index')"
                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition"
                    :class="
                        isCurrent('drive.billing.*')
                            ? 'bg-surface-container-lowest text-primary shadow-sm font-semibold'
                            : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface'
                    "
                >
                    <iconify-icon icon="mdi:credit-card-outline" class="text-lg"></iconify-icon>
                    {{ t('nav.billing') }}
                </Link>
                <Link
                    :href="route('drive.trash.index')"
                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg transition"
                    :class="
                        isCurrent('drive.trash.*')
                            ? 'bg-surface-container-lowest text-primary shadow-sm font-semibold'
                            : 'text-on-surface-variant hover:bg-surface-container hover:text-on-surface'
                    "
                >
                    <iconify-icon icon="mdi:delete-outline" class="text-lg"></iconify-icon>
                    {{ t('nav.trash') }}
                </Link>
            </nav>

            <div class="mt-auto space-y-3">
                <QuotaBar />

                <Link
                    v-if="user?.is_superadmin"
                    :href="route('admin.dashboard')"
                    class="flex items-center justify-center gap-2 w-full py-2 px-3 rounded-lg border border-outline-variant bg-surface-container-lowest text-xs font-semibold text-on-surface hover:bg-surface-container transition"
                >
                    <iconify-icon icon="mdi:shield-crown-outline" class="text-base text-primary"></iconify-icon>
                    {{ t('nav.admin') }}
                </Link>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex-1 min-w-0 flex flex-col">
            <header
                class="sticky top-0 z-20 h-16 px-4 sm:px-6 border-b border-outline-variant/60 bg-surface-container-lowest/90 backdrop-blur-md flex items-center justify-between gap-4"
            >
                <div class="flex-1 min-w-0 flex items-center gap-3">
                    <slot name="header-left" />
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <ThemeToggle />
                    <LanguageSwitcher />

                    <div class="hidden sm:flex items-center gap-2 pl-2 border-l border-outline-variant/60">
                        <div
                            class="w-8 h-8 rounded-full bg-primary/10 text-primary flex items-center justify-center font-semibold text-xs"
                        >
                            {{ user?.name?.slice(0, 2).toUpperCase() }}
                        </div>
                        <div class="text-xs leading-tight max-w-[140px] truncate">
                            <div class="font-semibold text-on-surface truncate">{{ user?.name }}</div>
                            <div class="text-on-surface-variant truncate">{{ user?.email }}</div>
                        </div>
                    </div>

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

            <DemoBanner />

            <!-- Flash Messages -->
            <div v-if="flash.success || flash.error" class="px-4 sm:px-6 pt-4">
                <div
                    v-if="flash.success"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-secondary-container/50 text-on-secondary-container text-sm font-medium border border-secondary/20"
                >
                    <iconify-icon icon="mdi:check-circle" class="text-lg"></iconify-icon>
                    {{ flash.success }}
                </div>
                <div
                    v-if="flash.error"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-error-container/60 text-on-error-container text-sm font-medium border border-error/20"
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
