<script setup lang="ts">
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';

const props = defineProps<{
    open: boolean;
}>();

const emit = defineEmits<{
    close: [];
    submit: [payload: { target_uuid: string; name: string }];
}>();

const { t } = useI18n();
const linkable = ref<Array<{ uuid: string; name: string; type: string; icon: string | null }>>([]);
const targetUuid = ref('');
const aliasName = ref('');

watch(
    () => props.open,
    async (val) => {
        if (!val) return;
        targetUuid.value = '';
        aliasName.value = '';
        const res = await axios.get(route('drive.items.linkable'));
        linkable.value = res.data.items || [];
    }
);

function handleSubmit() {
    if (!targetUuid.value) return;
    emit('submit', { target_uuid: targetUuid.value, name: aliasName.value.trim() });
}
</script>

<template>
    <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
        <div
            class="w-full max-w-md rounded-md bg-surface-container-lowest border border-outline-variant/50 p-6 shadow-xl space-y-4"
        >
            <div class="flex items-center justify-between">
                <h3 class="font-display font-semibold text-lg">{{ t('drive.newSymlink') }}</h3>
                <button type="button" class="text-on-surface-variant hover:text-on-surface" @click="emit('close')">
                    <iconify-icon icon="mdi:close" class="text-xl"></iconify-icon>
                </button>
            </div>

            <form class="space-y-4" @submit.prevent="handleSubmit">
                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-on-surface-variant">{{ t('ui.symlinkTarget') }}</label>
                    <select
                        v-model="targetUuid"
                        required
                        class="w-full rounded border border-outline-variant/50 bg-surface px-3 py-2 text-sm"
                    >
                        <option value="">{{ t('ui.selectOption') }}</option>
                        <option v-for="it in linkable" :key="it.uuid" :value="it.uuid">
                            [{{ it.type === 'folder' ? 'Pasta' : 'Arquivo' }}] {{ it.name }}
                        </option>
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-on-surface-variant">{{ t('ui.symlinkAlias') }}</label>
                    <input
                        v-model="aliasName"
                        type="text"
                        :placeholder="t('ui.symlinkPlaceholder')"
                        class="w-full rounded border border-outline-variant/50 bg-surface px-3 py-2 text-sm"
                    />
                </div>

                <div class="flex justify-end gap-2">
                    <button
                        type="button"
                        class="px-4 py-2 rounded text-xs font-semibold text-on-surface-variant hover:bg-surface-container-low"
                        @click="emit('close')"
                    >
                        {{ t('drive.cancel') }}
                    </button>
                    <button type="submit" class="px-4 py-2 rounded bg-primary text-on-primary text-xs font-semibold">
                        {{ t('drive.save') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
