<script setup lang="ts">
import { computed } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { PageProps, Plan } from '@/types';
import { formatBytes, formatCurrency } from '@/utils/format';

const props = defineProps<{
    plans: Plan[];
    selectedPlan: string;
}>();

const page = usePage<PageProps>();
const { t } = useI18n();
const locale = computed(() => page.props.locale || 'pt-BR');

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    plan: props.selectedPlan || 'free',
});

function submit() {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <PublicLayout>
        <div class="max-w-lg mx-auto px-4 py-12">
            <div
                class="rounded-md bg-surface-container-lowest border border-outline-variant/45 p-8 shadow-sm space-y-6"
            >
                <div class="space-y-1">
                    <h1 class="font-display text-2xl font-bold">{{ t('nav.register') }}</h1>
                    <p class="text-xs text-on-surface-variant">
                        Crie sua conta com 5 GB gratuitos ou escolha um plano mensal.
                    </p>
                </div>

                <form class="space-y-4" @submit.prevent="submit">
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-on-surface-variant">Nome completo</label>
                        <input
                            v-model="form.name"
                            type="text"
                            required
                            class="w-full rounded border border-outline-variant/50 bg-surface px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-primary/25"
                        />
                        <p v-if="form.errors.name" class="text-xs text-error">{{ form.errors.name }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-on-surface-variant">E-mail</label>
                        <input
                            v-model="form.email"
                            type="email"
                            required
                            class="w-full rounded border border-outline-variant/50 bg-surface px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-primary/25"
                        />
                        <p v-if="form.errors.email" class="text-xs text-error">{{ form.errors.email }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label class="text-xs font-semibold text-on-surface-variant">Senha</label>
                            <input
                                v-model="form.password"
                                type="password"
                                required
                                class="w-full rounded border border-outline-variant/50 bg-surface px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-primary/25"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-xs font-semibold text-on-surface-variant">Confirmar senha</label>
                            <input
                                v-model="form.password_confirmation"
                                type="password"
                                required
                                class="w-full rounded border border-outline-variant/50 bg-surface px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-primary/25"
                            />
                        </div>
                    </div>
                    <p v-if="form.errors.password" class="text-xs text-error">{{ form.errors.password }}</p>

                    <div class="space-y-2">
                        <label class="text-xs font-semibold text-on-surface-variant">Plano inicial</label>
                        <div class="grid grid-cols-2 gap-2">
                            <label
                                v-for="plan in plans"
                                :key="plan.id"
                                class="p-3 rounded-md border cursor-pointer transition text-xs"
                                :class="
                                    form.plan === plan.slug
                                        ? 'border-primary bg-primary/5 ring-1 ring-primary/20'
                                        : 'border-outline-variant/50 bg-surface hover:bg-surface-container-low'
                                "
                            >
                                <input v-model="form.plan" type="radio" :value="plan.slug" class="sr-only" />
                                <div class="font-semibold text-on-surface">
                                    {{ locale === 'pt-BR' ? plan.name_pt : plan.name_en }}
                                </div>
                                <div class="font-mono text-[11px] text-primary tabular-nums">
                                    {{ formatBytes(plan.storage_bytes, locale) }} •
                                    {{ formatCurrency(plan.monthly_price_cents, locale, plan.currency) }}
                                </div>
                            </label>
                        </div>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full py-2.5 rounded-md bg-primary text-on-primary text-sm font-semibold hover:bg-primary-container transition disabled:opacity-50"
                    >
                        {{ t('nav.register') }}
                    </button>
                </form>

                <p class="text-xs text-center text-on-surface-variant">
                    Já tem conta?
                    <Link :href="route('login')" class="text-primary font-semibold hover:underline">
                        {{ t('nav.login') }}
                    </Link>
                </p>
            </div>
        </div>
    </PublicLayout>
</template>
