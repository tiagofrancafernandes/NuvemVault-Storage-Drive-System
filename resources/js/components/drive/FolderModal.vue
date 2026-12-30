<script setup lang="ts">
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import type { DriveItem } from '@/types';

const props = defineProps<{
    open: boolean;
    editingFolder: DriveItem | null;
}>();

const emit = defineEmits<{
    close: [];
    submit: [payload: { name: string; icon: string; color: string }];
}>();

const { t } = useI18n();

const iconOptions = [
    'mdi:folder',
    'mdi:gavel',
    'mdi:bullhorn',
    'mdi:bank',
    'mdi:briefcase',
    'mdi:palette',
    'mdi:code-tags',
    'mdi:shield-lock',
];

const colorOptions = ['#0037B0', '#1D4ED8', '#006C4A', '#7F2500', '#A73400', '#BA1A1A', '#434655', '#6D28D9'];

const name = ref('');
const icon = ref('mdi:folder');
const color = ref('#0037B0');

watch(
    () => [props.open, props.editingFolder] as const,
    ([open, folder]) => {
        if (!open) return;
        name.value = folder?.name || '';
        icon.value = folder?.icon || 'mdi:folder';
        color.value = folder?.color || '#0037B0';
    }
);

function handleSubmit() {
    if (!name.value.trim()) return;
    emit('submit', { name: name.value.trim(), icon: icon.value, color: color.value });
}
</script>

<template>
    <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
        <div
            class="w-full max-w-md rounded-2xl bg-surface-container-lowest border border-outline-variant p-6 shadow-xl space-y-5"
        >
            <div class="flex items-center justify-between">
                <h3 class="font-display font-semibold text-lg">
                    {{ editingFolder ? t('drive.rename') : t('drive.newFolder') }}
                </h3>
                <button type="button" class="text-on-surface-variant hover:text-on-surface" @click="emit('close')">
                    <iconify-icon icon="mdi:close" class="text-xl"></iconify-icon>
                </button>
            </div>

            <form class="space-y-4" @submit.prevent="handleSubmit">
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-on-surface-variant">{{ t('drive.folderName') }}</label>
                    <input
                        v-model="name"
                        type="text"
                        required
                        autofocus
                        class="w-full rounded-lg border border-outline-variant bg-surface px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary/30"
                    />
                </div>

                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-on-surface-variant">{{ t('drive.folderIcon') }}</label>
                    <div class="grid grid-cols-4 gap-2">
                        <button
                            v-for="opt in iconOptions"
                            :key="opt"
                            type="button"
                            class="p-2.5 rounded-lg border flex items-center justify-center transition"
                            :class="
                                icon === opt
                                    ? 'border-primary bg-primary/10 text-primary ring-1 ring-primary/30'
                                    : 'border-outline-variant hover:bg-surface-container-low text-on-surface-variant'
                            "
                            @click="icon = opt"
                        >
                            <iconify-icon :icon="opt" class="text-xl"></iconify-icon>
                        </button>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-on-surface-variant">{{ t('drive.folderColor') }}</label>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="c in colorOptions"
                            :key="c"
                            type="button"
                            class="w-8 h-8 rounded-full border-2 transition"
                            :class="color === c ? 'border-on-surface scale-110' : 'border-transparent'"
                            :style="{ backgroundColor: c }"
                            @click="color = c"
                        ></button>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        class="px-4 py-2 rounded-lg text-xs font-semibold text-on-surface-variant hover:bg-surface-container-low"
                        @click="emit('close')"
                    >
                        {{ t('drive.cancel') }}
                    </button>
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-lg bg-primary text-on-primary text-xs font-semibold hover:bg-primary-container"
                    >
                        {{ t('drive.save') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
