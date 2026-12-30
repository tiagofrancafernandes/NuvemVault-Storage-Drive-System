<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { PageProps } from '@/types';

const props = defineProps<{
    prefillToken?: string | null;
    prefillItemUuid?: string | null;
    categories: string[];
}>();

const page = usePage<PageProps>();

const form = useForm({
    reporter_name: page.props.auth.user?.name || '',
    reporter_email: page.props.auth.user?.email || '',
    category: 'copyright',
    description: '',
    evidence_url: '',
    share_token: props.prefillToken || '',
    item_uuid: props.prefillItemUuid || '',
});

const categoryLabels: Record<string, string> = {
    copyright: 'Violação de Direitos Autorais (DMCA)',
    pornography: 'Pornografia / Conteúdo explícito',
    violence: 'Violência / Ameaças',
    crime: 'Crime / Atividade ilegal',
    malware: 'Malware / Vírus',
    other: 'Outro',
};

function submit() {
    form.post(route('report.store'), {
        onSuccess: () => form.reset('description', 'evidence_url'),
    });
}
</script>

<template>
    <PublicLayout>
        <div class="max-w-xl mx-auto px-4 py-12">
            <div class="rounded-2xl bg-surface-container-lowest border border-outline-variant/70 p-8 space-y-6">
                <div class="space-y-1">
                    <h1 class="font-display text-2xl font-bold">Canal de Denúncias e Direitos Autorais</h1>
                    <p class="text-xs text-on-surface-variant">
                        Relate violações de direitos autorais, pornografia, violência, crimes ou arquivos suspeitos.
                    </p>
                </div>

                <div
                    v-if="page.props.flash.success"
                    class="p-3 rounded-lg bg-secondary-container/50 text-on-secondary-container text-xs font-medium"
                >
                    {{ page.props.flash.success }}
                </div>

                <form class="space-y-4" @submit.prevent="submit">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-on-surface-variant">Seu nome</label>
                            <input
                                v-model="form.reporter_name"
                                type="text"
                                required
                                class="w-full rounded-lg border border-outline-variant bg-surface px-3 py-2 text-sm"
                            />
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-semibold text-on-surface-variant">Seu e-mail</label>
                            <input
                                v-model="form.reporter_email"
                                type="email"
                                required
                                class="w-full rounded-lg border border-outline-variant bg-surface px-3 py-2 text-sm"
                            />
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-on-surface-variant">Categoria</label>
                        <select
                            v-model="form.category"
                            class="w-full rounded-lg border border-outline-variant bg-surface px-3 py-2 text-sm"
                        >
                            <option v-for="cat in categories" :key="cat" :value="cat">
                                {{ categoryLabels[cat] || cat }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-on-surface-variant">URL de evidência (opcional)</label>
                        <input
                            v-model="form.evidence_url"
                            type="url"
                            placeholder="https://..."
                            class="w-full rounded-lg border border-outline-variant bg-surface px-3 py-2 text-sm"
                        />
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-semibold text-on-surface-variant">Descrição detalhada</label>
                        <textarea
                            v-model="form.description"
                            rows="4"
                            required
                            minlength="10"
                            class="w-full rounded-lg border border-outline-variant bg-surface px-3 py-2 text-sm"
                        ></textarea>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full py-2.5 rounded-xl bg-error text-on-error text-sm font-semibold hover:opacity-90 transition"
                    >
                        Enviar denúncia
                    </button>
                </form>
            </div>
        </div>
    </PublicLayout>
</template>
