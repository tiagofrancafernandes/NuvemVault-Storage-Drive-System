<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import type { PageProps } from '@/types';

const page = usePage<PageProps>();
const { t } = useI18n();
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
            <strong class="font-semibold">{{ t('ui.demoTitle') }}</strong>
            {{ t('ui.demoBody') }}
            <span v-if="policy" class="font-mono">
                {{
                    t('ui.demoUploadPolicy', {
                        max: policy.max_upload_size_mb,
                        extensions: policy.allowed_extensions.join(', '),
                    })
                }}
            </span>
        </div>
    </div>
</template>
