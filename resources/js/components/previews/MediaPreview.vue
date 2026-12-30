<script setup lang="ts">
defineProps<{
    url: string;
    kind: 'image' | 'video';
    name: string;
}>();
</script>

<template>
    <div class="w-full h-full flex items-center justify-center bg-surface-container-low p-6 overflow-auto">
        <img
            v-if="kind === 'image'"
            :src="url"
            :alt="name"
            class="max-w-full max-h-full rounded-lg shadow-md object-contain"
        />
        <video
            v-else
            :src="url"
            controls
            playsinline
            class="max-w-full max-h-full rounded-lg shadow-lg bg-black"
        ></video>
    </div>
</template>
