<script setup lang="ts">
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    url: string;
    kind: 'image' | 'video';
    name: string;
}>();

const MIN_ZOOM = 0.01;
const DEFAULT_ZOOM = 1;
const MAX_ZOOM = 3;
const ZOOM_STEP = 0.1;
const DEFAULT_ORIGIN = 50;
const ZOOM_PRESETS = [0.01, 0.1, 0.25, 0.5, 0.75, 1, 1.25, 1.5, 1.75, 2, 2.5, 3];

const imageRef = ref<HTMLImageElement | null>(null);
const zoom = ref(DEFAULT_ZOOM);
const originX = ref(DEFAULT_ORIGIN);
const originY = ref(DEFAULT_ORIGIN);
const offsetX = ref(0);
const offsetY = ref(0);
const isDragging = ref(false);
const dragStartX = ref(0);
const dragStartY = ref(0);
const isPresetsOpen = ref(false);

const zoomPercent = computed(() => Math.round(zoom.value * 100));
const isZoomed = computed(() => zoom.value > DEFAULT_ZOOM);
const isModifiedZoom = computed(() => zoom.value !== DEFAULT_ZOOM);

const imageStyle = computed(() => ({
    transform: `translate(${offsetX.value}px, ${offsetY.value}px) scale(${zoom.value})`,
    transformOrigin: `${originX.value}% ${originY.value}%`,
}));

function clamp(value: number, min: number, max: number): number {
    return Math.min(max, Math.max(min, value));
}

function resetZoom() {
    zoom.value = DEFAULT_ZOOM;
    originX.value = DEFAULT_ORIGIN;
    originY.value = DEFAULT_ORIGIN;
    offsetX.value = 0;
    offsetY.value = 0;
    isDragging.value = false;
    isPresetsOpen.value = false;
}

function updateOriginFromPointer(clientX: number, clientY: number) {
    if (!imageRef.value) {
        return;
    }

    const rect = imageRef.value.getBoundingClientRect();
    if (rect.width === 0 || rect.height === 0) {
        return;
    }

    const percentX = ((clientX - rect.left) / rect.width) * 100;
    const percentY = ((clientY - rect.top) / rect.height) * 100;

    originX.value = clamp(percentX, 0, 100);
    originY.value = clamp(percentY, 0, 100);
}

function applyZoom(nextZoom: number) {
    const clamped = clamp(Number(nextZoom.toFixed(2)), MIN_ZOOM, MAX_ZOOM);
    zoom.value = clamped;

    if (clamped <= DEFAULT_ZOOM) {
        offsetX.value = 0;
        offsetY.value = 0;
        originX.value = DEFAULT_ORIGIN;
        originY.value = DEFAULT_ORIGIN;
    }
}

function selectPreset(preset: number) {
    applyZoom(preset);
    isPresetsOpen.value = false;
}

function togglePresets() {
    isPresetsOpen.value = !isPresetsOpen.value;
}

function handleWheel(event: WheelEvent) {
    if (props.kind !== 'image') {
        return;
    }

    event.preventDefault();
    isPresetsOpen.value = false;

    const delta = event.deltaY < 0 ? ZOOM_STEP : -ZOOM_STEP;
    const nextZoom = zoom.value + delta;

    if (nextZoom > DEFAULT_ZOOM) {
        updateOriginFromPointer(event.clientX, event.clientY);
    }

    applyZoom(nextZoom);
}

function handleDoubleClick(event: MouseEvent) {
    if (props.kind !== 'image') {
        return;
    }

    isPresetsOpen.value = false;

    if (isModifiedZoom.value) {
        resetZoom();
        return;
    }

    updateOriginFromPointer(event.clientX, event.clientY);
    applyZoom(MAX_ZOOM);
}

function handlePointerDown(event: PointerEvent) {
    isPresetsOpen.value = false;

    if (!isZoomed.value || event.button !== 0) {
        return;
    }

    event.preventDefault();
    isDragging.value = true;
    dragStartX.value = event.clientX - offsetX.value;
    dragStartY.value = event.clientY - offsetY.value;

    const target = event.currentTarget as HTMLElement | null;
    target?.setPointerCapture(event.pointerId);
}

function handlePointerMove(event: PointerEvent) {
    if (!isDragging.value) {
        return;
    }

    offsetX.value = event.clientX - dragStartX.value;
    offsetY.value = event.clientY - dragStartY.value;
}

function handlePointerUp(event: PointerEvent) {
    if (!isDragging.value) {
        return;
    }

    isDragging.value = false;
    const target = event.currentTarget as HTMLElement | null;
    target?.releasePointerCapture(event.pointerId);
}

watch(() => props.url, resetZoom);
</script>

<template>
    <div
        class="relative w-full h-full flex items-center justify-center bg-surface-container-low p-6 overflow-hidden select-none"
        @wheel="handleWheel"
        @click="isPresetsOpen = false"
    >
        <img
            v-if="kind === 'image'"
            ref="imageRef"
            :src="url"
            :alt="name"
            draggable="false"
            :style="imageStyle"
            :class="[
                'max-w-full max-h-full rounded shadow-md object-contain motion-reduce:transition-none',
                {
                    'cursor-grabbing': isDragging,
                    'cursor-grab': isZoomed && !isDragging,
                    'cursor-zoom-in': !isZoomed,
                    'transition-transform duration-150 ease-out': !isDragging,
                },
            ]"
            @dblclick="handleDoubleClick"
            @pointerdown="handlePointerDown"
            @pointermove="handlePointerMove"
            @pointerup="handlePointerUp"
            @pointercancel="handlePointerUp"
        />
        <video v-else :src="url" controls playsinline class="max-w-full max-h-full rounded shadow-lg bg-black"></video>

        <!-- Floating zoom controls for images -->
        <div
            v-if="kind === 'image'"
            class="absolute bottom-4 left-1/2 -translate-x-1/2 inline-flex items-center gap-1 px-2 py-1 rounded bg-surface-container-lowest/90 backdrop-blur-md border border-outline-variant/50 shadow-sm text-xs"
            @click.stop
        >
            <button
                type="button"
                class="w-7 h-7 rounded-sm inline-flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition-colors duration-150 disabled:opacity-40 disabled:cursor-not-allowed focus:outline-none focus:ring-1 focus:ring-primary/25"
                title="Zoom out"
                :disabled="zoom <= MIN_ZOOM"
                @click="applyZoom(zoom - ZOOM_STEP)"
            >
                <iconify-icon icon="mdi:minus" class="text-base"></iconify-icon>
            </button>

            <div class="relative">
                <button
                    type="button"
                    class="min-w-[54px] h-7 px-2 rounded-sm inline-flex items-center justify-center gap-0.5 font-mono text-[11px] font-semibold text-on-surface tabular-nums hover:bg-surface-container transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25"
                    title="Selecionar zoom"
                    @click="togglePresets"
                >
                    <span>{{ zoomPercent }}%</span>
                    <iconify-icon icon="mdi:chevron-up" class="text-xs text-on-surface-variant"></iconify-icon>
                </button>

                <div
                    v-if="isPresetsOpen"
                    class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 w-24 py-1 rounded-md bg-surface-container-lowest border border-outline-variant/50 shadow-lg flex flex-col max-h-80 overflow-y-auto"
                >
                    <button
                        v-for="preset in ZOOM_PRESETS"
                        :key="preset"
                        type="button"
                        :class="[
                            'px-3 py-1.5 text-left font-mono text-[11px] tabular-nums transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25',
                            {
                                'bg-primary/10 text-primary font-semibold': Math.abs(zoom - preset) < 0.005,
                                'text-on-surface hover:bg-surface-container-low': Math.abs(zoom - preset) >= 0.005,
                            },
                        ]"
                        @click="selectPreset(preset)"
                    >
                        {{ Math.round(preset * 100) }}%
                    </button>
                </div>
            </div>

            <button
                type="button"
                class="w-7 h-7 rounded-sm inline-flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition-colors duration-150 disabled:opacity-40 disabled:cursor-not-allowed focus:outline-none focus:ring-1 focus:ring-primary/25"
                title="Zoom in"
                :disabled="zoom >= MAX_ZOOM"
                @click="applyZoom(zoom + ZOOM_STEP)"
            >
                <iconify-icon icon="mdi:plus" class="text-base"></iconify-icon>
            </button>

            <div v-if="isModifiedZoom" class="w-px h-4 bg-outline-variant/50 mx-0.5"></div>

            <button
                v-if="isModifiedZoom"
                type="button"
                class="h-7 px-2 rounded-sm inline-flex items-center gap-1 text-[11px] font-semibold text-primary hover:bg-surface-container transition-colors duration-150 focus:outline-none focus:ring-1 focus:ring-primary/25"
                title="Resetar zoom (100%)"
                @click="resetZoom"
            >
                Reset
            </button>
        </div>
    </div>
</template>
