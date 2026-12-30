<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import type { PageProps } from '@/types';

const page = usePage<PageProps>();
const isDemo = computed(() => Boolean(page.props.auth.user?.is_demo));
const policy = computed(() => page.props.demoPolicy);
</script>

<template>
    <div
        v-if="isDemo"
        class="mx-4 sm:mx-6 mt-4 flex items-start gap-2.5 px-4 py-2.5 rounded-md bg-surface-variant/70 border border-outline-variant/50 text-xs text-on-surface"
    >
        <iconify-icon icon="mdi:information-outline" class="text-base text-primary shrink-0 mt-0.5"></iconify-icon>
        <div class="leading-relaxed">
            <strong class="font-semibold">Conta de demonstração:</strong>
            alteração de plano, compra de espaço vitalício e exclusão definitiva da lixeira estão desabilitadas.
            <span v-if="policy" class="font-mono">
                Uploads permitidos: até {{ policy.max_upload_size_mb }} MB ({{ policy.allowed_extensions.join(', ') }}).
            </span>
        </div>
    </div>
</template>
