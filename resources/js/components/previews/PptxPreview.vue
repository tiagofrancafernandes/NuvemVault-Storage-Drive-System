<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import JSZip from 'jszip';

const { t } = useI18n();

const props = defineProps<{
    url: string;
}>();

interface SlideData {
    index: number;
    texts: string[];
}

const loading = ref(true);
const error = ref<string | null>(null);
const slides = ref<SlideData[]>([]);
const currentIndex = ref(0);

const activeSlide = computed(() => slides.value[currentIndex.value] || null);

async function loadPptx() {
    loading.value = true;
    error.value = null;
    slides.value = [];

    try {
        const res = await fetch(props.url, { credentials: 'same-origin' });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const buffer = await res.arrayBuffer();
        const zip = await JSZip.loadAsync(buffer);

        const slideFiles = Object.keys(zip.files)
            .filter((name) => /^ppt\/slides\/slide\d+\.xml$/i.test(name))
            .sort((a, b) => {
                const numA = parseInt(a.match(/slide(\d+)\.xml/i)?.[1] || '0', 10);
                const numB = parseInt(b.match(/slide(\d+)\.xml/i)?.[1] || '0', 10);
                return numA - numB;
            });

        const parser = new DOMParser();
        const parsed: SlideData[] = [];

        for (let i = 0; i < slideFiles.length; i++) {
            const xmlText = await zip.files[slideFiles[i]].async('string');
            const xml = parser.parseFromString(xmlText, 'application/xml');
            const textNodes = Array.from(xml.getElementsByTagName('a:t'));
            const texts = textNodes.map((n) => n.textContent?.trim() || '').filter(Boolean);
            parsed.push({ index: i + 1, texts });
        }

        slides.value = parsed;
        currentIndex.value = 0;
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Failed to parse PPTX';
    } finally {
        loading.value = false;
    }
}

onMounted(loadPptx);
watch(() => props.url, loadPptx);
</script>

<template>
    <div class="flex flex-col w-full h-full bg-surface-container-low">
        <div
            class="flex items-center justify-center gap-3 px-4 py-2 border-b border-outline-variant/40 bg-surface-container-lowest text-xs"
        >
            <button
                type="button"
                class="p-1.5 rounded hover:bg-surface-container disabled:opacity-40"
                :disabled="currentIndex <= 0"
                @click="currentIndex--"
            >
                <iconify-icon icon="mdi:chevron-left" class="text-base"></iconify-icon>
            </button>
            <span class="font-mono tabular-nums">
                Slide {{ slides.length ? currentIndex + 1 : 0 }} / {{ slides.length }}
            </span>
            <button
                type="button"
                class="p-1.5 rounded hover:bg-surface-container disabled:opacity-40"
                :disabled="currentIndex >= slides.length - 1"
                @click="currentIndex++"
            >
                <iconify-icon icon="mdi:chevron-right" class="text-base"></iconify-icon>
            </button>
        </div>

        <div class="flex-1 overflow-auto p-6 flex items-center justify-center">
            <div v-if="loading" class="flex items-center gap-2 text-sm text-on-surface-variant">
                <iconify-icon icon="mdi:loading" class="animate-spin text-xl text-primary"></iconify-icon>
                Carregando apresentação PPTX...
            </div>
            <div v-else-if="error" class="p-4 rounded bg-error-container text-on-error-container text-sm">
                {{ error }}
            </div>
            <div
                v-else-if="activeSlide"
                class="w-full max-w-4xl aspect-video rounded-md bg-white text-slate-900 shadow-lg border border-outline-variant/40 p-10 flex flex-col justify-center gap-4 overflow-auto"
            >
                <div class="text-xs font-mono text-slate-400 uppercase tracking-wider">
                    Slide {{ activeSlide.index }}
                </div>
                <p
                    v-for="(line, idx) in activeSlide.texts"
                    :key="idx"
                    :class="
                        idx === 0
                            ? 'font-display text-2xl font-bold text-slate-900'
                            : 'text-base text-slate-700 leading-relaxed'
                    "
                >
                    {{ line }}
                </p>
                <p v-if="!activeSlide.texts.length" class="text-sm text-slate-400 italic">
                    {{ t('preview.pptxEmpty') }}
                </p>
            </div>
        </div>
    </div>
</template>
