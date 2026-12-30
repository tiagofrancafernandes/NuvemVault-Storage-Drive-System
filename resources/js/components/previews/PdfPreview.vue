<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import * as pdfjsLib from 'pdfjs-dist';
import pdfWorkerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

pdfjsLib.GlobalWorkerOptions.workerSrc = pdfWorkerUrl;

const props = defineProps<{
    url: string;
}>();

const canvasRef = ref<HTMLCanvasElement | null>(null);
const loading = ref(true);
const error = ref<string | null>(null);
const pageNum = ref(1);
const numPages = ref(0);
const scale = ref(1.25);

let pdfDoc: pdfjsLib.PDFDocumentProxy | null = null;

async function renderPage(num: number) {
    if (!pdfDoc || !canvasRef.value) return;
    const page = await pdfDoc.getPage(num);
    const viewport = page.getViewport({ scale: scale.value });
    const canvas = canvasRef.value;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    canvas.width = viewport.width;
    canvas.height = viewport.height;
    await page.render({ canvasContext: ctx, viewport }).promise;
}

async function loadPdf() {
    loading.value = true;
    error.value = null;
    try {
        const res = await fetch(props.url, { credentials: 'same-origin' });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const buffer = await res.arrayBuffer();
        pdfDoc = await pdfjsLib.getDocument({ data: buffer }).promise;
        numPages.value = pdfDoc.numPages;
        pageNum.value = 1;
        await renderPage(1);
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Failed to load PDF';
    } finally {
        loading.value = false;
    }
}

function prevPage() {
    if (pageNum.value <= 1) return;
    pageNum.value--;
    renderPage(pageNum.value);
}

function nextPage() {
    if (pageNum.value >= numPages.value) return;
    pageNum.value++;
    renderPage(pageNum.value);
}

function zoom(delta: number) {
    scale.value = Math.max(0.6, Math.min(2.5, Number((scale.value + delta).toFixed(2))));
    renderPage(pageNum.value);
}

onMounted(loadPdf);
watch(() => props.url, loadPdf);
</script>

<template>
    <div class="flex flex-col w-full h-full bg-surface-container-low">
        <div
            class="flex items-center justify-center gap-3 px-4 py-2 border-b border-outline-variant/60 bg-surface-container-lowest text-xs"
        >
            <button
                type="button"
                class="p-1.5 rounded hover:bg-surface-container disabled:opacity-40"
                :disabled="pageNum <= 1"
                @click="prevPage"
            >
                <iconify-icon icon="mdi:chevron-left" class="text-base"></iconify-icon>
            </button>
            <span class="font-mono tabular-nums">{{ pageNum }} / {{ numPages || '—' }}</span>
            <button
                type="button"
                class="p-1.5 rounded hover:bg-surface-container disabled:opacity-40"
                :disabled="pageNum >= numPages"
                @click="nextPage"
            >
                <iconify-icon icon="mdi:chevron-right" class="text-base"></iconify-icon>
            </button>
            <span class="w-px h-4 bg-outline-variant/60"></span>
            <button type="button" class="p-1.5 rounded hover:bg-surface-container" @click="zoom(-0.2)">
                <iconify-icon icon="mdi:magnify-minus-outline" class="text-base"></iconify-icon>
            </button>
            <span class="font-mono tabular-nums">{{ Math.round(scale * 100) }}%</span>
            <button type="button" class="p-1.5 rounded hover:bg-surface-container" @click="zoom(0.2)">
                <iconify-icon icon="mdi:magnify-plus-outline" class="text-base"></iconify-icon>
            </button>
        </div>

        <div class="flex-1 overflow-auto p-4 flex justify-center items-start">
            <div v-if="loading" class="flex items-center justify-center h-64 text-sm text-on-surface-variant gap-2">
                <iconify-icon icon="mdi:loading" class="animate-spin text-xl text-primary"></iconify-icon>
                Carregando PDF...
            </div>
            <div v-else-if="error" class="p-4 rounded-lg bg-error-container text-on-error-container text-sm">
                {{ error }}
            </div>
            <canvas v-show="!loading && !error" ref="canvasRef" class="shadow-md rounded bg-white max-w-full"></canvas>
        </div>
    </div>
</template>
