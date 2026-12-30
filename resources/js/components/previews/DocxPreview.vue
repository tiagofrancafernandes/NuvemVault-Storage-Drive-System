<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import { renderAsync } from 'docx-preview';

const props = defineProps<{
    url: string;
}>();

const container = ref<HTMLElement | null>(null);
const loading = ref(true);
const error = ref<string | null>(null);

async function loadDocx() {
    if (!container.value) return;
    loading.value = true;
    error.value = null;
    container.value.innerHTML = '';

    try {
        const res = await fetch(props.url, { credentials: 'same-origin' });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const blob = await res.blob();
        await renderAsync(blob, container.value, undefined, {
            inWrapper: true,
            ignoreWidth: false,
            ignoreHeight: false,
            className: 'nv-docx',
        });
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Failed to render DOCX';
    } finally {
        loading.value = false;
    }
}

onMounted(loadDocx);
watch(() => props.url, loadDocx);
</script>

<template>
    <div class="w-full h-full overflow-auto bg-surface-container-low p-4">
        <div v-if="loading" class="flex items-center justify-center h-64 text-sm text-on-surface-variant gap-2">
            <iconify-icon icon="mdi:loading" class="animate-spin text-xl text-primary"></iconify-icon>
            Carregando DOCX...
        </div>
        <div v-if="error" class="p-4 rounded-lg bg-error-container text-on-error-container text-sm">
            {{ error }}
        </div>
        <div ref="container" class="mx-auto max-w-4xl bg-white text-black rounded-lg shadow-sm overflow-hidden"></div>
    </div>
</template>
