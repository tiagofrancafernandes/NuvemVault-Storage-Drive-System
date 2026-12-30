<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import PublicLayout from '@/layouts/PublicLayout.vue';

const { t } = useI18n();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <PublicLayout>
        <div class="max-w-md mx-auto px-4 py-16">
            <div
                class="rounded-md bg-surface-container-lowest border border-outline-variant/45 p-8 shadow-sm space-y-6"
            >
                <div class="space-y-1">
                    <h1 class="font-display text-2xl font-bold">{{ t('nav.login') }}</h1>
                    <p class="text-xs text-on-surface-variant">
                        Demo:
                        <span class="font-mono">demo@nuvemvault.local</span>
                        / Admin:
                        <span class="font-mono">admin@nuvemvault.local</span>
                        (senha:
                        <span class="font-mono">password</span>
                        )
                    </p>
                </div>

                <form class="space-y-4" @submit.prevent="submit">
                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-on-surface-variant">E-mail</label>
                        <input
                            v-model="form.email"
                            type="email"
                            required
                            autofocus
                            class="w-full rounded border border-outline-variant/50 bg-surface px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-primary/25"
                        />
                        <p v-if="form.errors.email" class="text-xs text-error">{{ form.errors.email }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-semibold text-on-surface-variant">Senha</label>
                        <input
                            v-model="form.password"
                            type="password"
                            required
                            class="w-full rounded border border-outline-variant/50 bg-surface px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-primary/25"
                        />
                    </div>

                    <label class="flex items-center gap-2 text-xs text-on-surface-variant">
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            class="rounded border-outline-variant/50 text-primary"
                        />
                        Manter conectado
                    </label>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full py-2.5 rounded-md bg-primary text-on-primary text-sm font-semibold hover:bg-primary-container transition disabled:opacity-50"
                    >
                        {{ t('nav.login') }}
                    </button>
                </form>

                <p class="text-xs text-center text-on-surface-variant">
                    Não tem conta?
                    <Link :href="route('register')" class="text-primary font-semibold hover:underline">
                        {{ t('nav.register') }}
                    </Link>
                </p>
            </div>
        </div>
    </PublicLayout>
</template>
