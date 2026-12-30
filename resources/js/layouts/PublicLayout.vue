<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import LanguageSwitcher from '@/components/common/LanguageSwitcher.vue';
import ThemeToggle from '@/components/common/ThemeToggle.vue';
import type { PageProps } from '@/types';

const page = usePage<PageProps>();
const { t } = useI18n();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <div class="min-h-screen flex flex-col bg-surface text-on-surface">
        <header
            class="sticky top-0 z-30 border-b border-outline-variant/60 bg-surface-container-lowest/90 backdrop-blur-md"
        >
            <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                <Link :href="route('home')" class="flex items-center gap-2.5 shrink-0">
                    <div
                        class="w-9 h-9 rounded-lg bg-primary text-on-primary flex items-center justify-center shadow-sm"
                    >
                        <iconify-icon icon="mdi:cloud-lock" class="text-xl"></iconify-icon>
                    </div>
                    <span class="font-display font-bold text-lg tracking-tight">{{ t('brand') }}</span>
                </Link>

                <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-on-surface-variant">
                    <Link :href="route('home') + '#plans'" class="hover:text-on-surface transition">
                        {{ t('nav.plans') }}
                    </Link>
                    <Link :href="route('home') + '#lifetime'" class="hover:text-on-surface transition">
                        {{ t('nav.lifetime') }}
                    </Link>
                    <Link :href="route('report.create')" class="hover:text-on-surface transition">
                        {{ t('nav.report') }}
                    </Link>
                </nav>

                <div class="flex items-center gap-2.5">
                    <ThemeToggle />
                    <LanguageSwitcher />

                    <template v-if="user">
                        <Link
                            v-if="user.is_superadmin"
                            :href="route('admin.dashboard')"
                            class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border border-outline-variant hover:bg-surface-container-low transition"
                        >
                            <iconify-icon icon="mdi:shield-crown-outline" class="text-sm"></iconify-icon>
                            {{ t('nav.admin') }}
                        </Link>
                        <Link
                            :href="route('drive.index')"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-primary text-on-primary text-sm font-semibold hover:bg-primary-container transition"
                        >
                            <iconify-icon icon="mdi:folder-open" class="text-base"></iconify-icon>
                            {{ t('nav.myDrive') }}
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="px-3 py-1.5 rounded-lg text-sm font-medium text-on-surface hover:bg-surface-container-low transition"
                        >
                            {{ t('nav.login') }}
                        </Link>
                        <Link
                            :href="route('register')"
                            class="inline-flex items-center px-4 py-2 rounded-lg bg-primary text-on-primary text-sm font-semibold hover:bg-primary-container transition"
                        >
                            {{ t('nav.register') }}
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="border-t border-outline-variant/60 bg-surface-container-low py-8 mt-16">
            <div
                class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-on-surface-variant"
            >
                <div class="flex items-center gap-2">
                    <iconify-icon icon="mdi:cloud-lock" class="text-base text-primary"></iconify-icon>
                    <span class="font-semibold text-on-surface">{{ t('brand') }}</span>
                    <span>•</span>
                    <span>Cloud Drive & JS Office Previews</span>
                </div>
                <div class="flex items-center gap-4">
                    <Link :href="route('report.create')" class="hover:text-on-surface transition">
                        {{ t('nav.report') }}
                    </Link>
                    <Link :href="route('home') + '#plans'" class="hover:text-on-surface transition">
                        {{ t('nav.plans') }}
                    </Link>
                </div>
            </div>
        </footer>
    </div>
</template>
