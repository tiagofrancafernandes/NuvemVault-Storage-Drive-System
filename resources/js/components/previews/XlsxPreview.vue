<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import readXlsxFile from 'read-excel-file/browser';

const props = defineProps<{
    url: string;
}>();

const loading = ref(true);
const error = ref<string | null>(null);
const sheetNames = ref<string[]>([]);
const activeSheet = ref('');
const sheetsData = ref<Record<string, string[][]>>({});

const rows = computed(() => sheetsData.value[activeSheet.value] || []);

function formatCell(value: unknown): string {
    if (value === null || value === undefined) return '';
    if (value instanceof Date) return value.toLocaleDateString();
    return String(value);
}

function parseCsv(text: string): string[][] {
    const result: string[][] = [];
    let row: string[] = [];
    let cell = '';
    let inQuotes = false;

    for (let i = 0; i < text.length; i++) {
        const ch = text[i];
        const next = text[i + 1];

        if (ch === '"' && inQuotes && next === '"') {
            cell += '"';
            i++;
        } else if (ch === '"') {
            inQuotes = !inQuotes;
        } else if ((ch === ',' || ch === ';') && !inQuotes) {
            row.push(cell);
            cell = '';
        } else if ((ch === '\n' || (ch === '\r' && next === '\n')) && !inQuotes) {
            if (ch === '\r') i++;
            row.push(cell);
            result.push(row);
            row = [];
            cell = '';
        } else {
            cell += ch;
        }
    }

    if (cell.length > 0 || row.length > 0) {
        row.push(cell);
        result.push(row);
    }

    return result;
}

async function loadSpreadsheet() {
    loading.value = true;
    error.value = null;

    try {
        const res = await fetch(props.url, { credentials: 'same-origin' });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);

        const contentType = (res.headers.get('content-type') || '').toLowerCase();
        const isCsv = contentType.includes('csv') || props.url.toLowerCase().endsWith('.csv');

        if (isCsv) {
            const text = await res.text();
            sheetNames.value = ['CSV'];
            sheetsData.value = { CSV: parseCsv(text) };
            activeSheet.value = 'CSV';
            return;
        }

        const blob = await res.blob();
        const sheets = await readXlsxFile(blob);

        const names: string[] = [];
        const map: Record<string, string[][]> = {};
        for (const s of sheets) {
            const sheetTitle = s.sheet || `Sheet ${names.length + 1}`;
            names.push(sheetTitle);
            map[sheetTitle] = (s.data || []).map((r) => r.map(formatCell));
        }

        sheetNames.value = names;
        sheetsData.value = map;
        activeSheet.value = names[0] || '';
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Failed to load spreadsheet';
    } finally {
        loading.value = false;
    }
}

onMounted(loadSpreadsheet);
watch(() => props.url, loadSpreadsheet);
</script>

<template>
    <div class="flex flex-col w-full h-full bg-surface-container-lowest">
        <div
            v-if="sheetNames.length > 1"
            class="flex items-center gap-1 px-4 py-2 border-b border-outline-variant/60 bg-surface-container-low overflow-x-auto"
        >
            <button
                v-for="name in sheetNames"
                :key="name"
                type="button"
                class="px-3 py-1 rounded-md text-xs font-semibold whitespace-nowrap transition"
                :class="
                    activeSheet === name
                        ? 'bg-surface-container-lowest text-primary shadow-sm border border-outline-variant/60'
                        : 'text-on-surface-variant hover:text-on-surface'
                "
                @click="activeSheet = name"
            >
                {{ name }}
            </button>
        </div>

        <div class="flex-1 overflow-auto p-4">
            <div v-if="loading" class="flex items-center justify-center h-64 text-sm text-on-surface-variant gap-2">
                <iconify-icon icon="mdi:loading" class="animate-spin text-xl text-primary"></iconify-icon>
                Carregando planilha...
            </div>
            <div v-else-if="error" class="p-4 rounded-lg bg-error-container text-on-error-container text-sm">
                {{ error }}
            </div>
            <table v-else class="min-w-full border-collapse text-xs font-mono">
                <tbody>
                    <tr
                        v-for="(row, rIdx) in rows"
                        :key="rIdx"
                        :class="rIdx === 0 ? 'bg-surface-container font-semibold' : 'hover:bg-surface-container-low/60'"
                    >
                        <td
                            class="px-2 py-1.5 border border-outline-variant/50 text-on-surface-variant bg-surface-container-low text-center w-10"
                        >
                            {{ rIdx + 1 }}
                        </td>
                        <td
                            v-for="(cell, cIdx) in row"
                            :key="cIdx"
                            class="px-3 py-1.5 border border-outline-variant/50 text-on-surface whitespace-nowrap"
                        >
                            {{ cell }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
