<script setup lang="ts">
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import axios from 'axios';
import PermissionBadge from '@/components/common/PermissionBadge.vue';
import type { DriveItem, DriveShare } from '@/types';

const props = defineProps<{
    item: DriveItem | null;
    teams: Array<{ id: number; name: string }>;
}>();

const emit = defineEmits<{
    close: [];
}>();

const { t } = useI18n();
const shares = ref<DriveShare[]>([]);
const email = ref('');
const emailPermission = ref<'viewer' | 'commenter' | 'editor'>('viewer');
const teamId = ref<number | ''>('');
const teamPermission = ref<'viewer' | 'commenter' | 'editor'>('editor');
const publicPermission = ref<'viewer' | 'commenter' | 'editor'>('viewer');
const copiedId = ref<number | null>(null);

async function loadShares() {
    if (!props.item) return;
    const res = await axios.get(route('drive.items.shares.index', props.item.uuid));
    shares.value = res.data.shares || [];
}

watch(
    () => props.item,
    (val) => {
        if (val) loadShares();
    }
);

async function addEmailShare() {
    if (!props.item || !email.value.trim()) return;
    await axios.post(route('drive.items.shares.store', props.item.uuid), {
        share_type: 'user',
        email: email.value.trim(),
        permission: emailPermission.value,
    });
    email.value = '';
    await loadShares();
}

async function addTeamShare() {
    if (!props.item || !teamId.value) return;
    await axios.post(route('drive.items.shares.store', props.item.uuid), {
        share_type: 'team',
        team_id: Number(teamId.value),
        permission: teamPermission.value,
    });
    teamId.value = '';
    await loadShares();
}

async function createPublicLink() {
    if (!props.item) return;
    await axios.post(route('drive.items.shares.store', props.item.uuid), {
        share_type: 'public_link',
        permission: publicPermission.value,
    });
    await loadShares();
}

async function revokeShare(shareId: number) {
    if (!props.item) return;
    await axios.delete(route('drive.items.shares.destroy', [props.item.uuid, shareId]));
    await loadShares();
}

async function copyUrl(share: DriveShare) {
    if (!share.public_url) return;
    await navigator.clipboard.writeText(share.public_url);
    copiedId.value = share.id;
    setTimeout(() => {
        if (copiedId.value === share.id) copiedId.value = null;
    }, 1800);
}
</script>

<template>
    <div v-if="item" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
        <div
            class="w-full max-w-lg rounded-2xl bg-surface-container-lowest border border-outline-variant p-6 shadow-xl space-y-5 max-h-[90vh] overflow-y-auto"
        >
            <div class="flex items-center justify-between">
                <h3 class="font-display font-semibold text-lg truncate">{{ t('share.title') }}: {{ item.name }}</h3>
                <button type="button" class="text-on-surface-variant hover:text-on-surface" @click="emit('close')">
                    <iconify-icon icon="mdi:close" class="text-xl"></iconify-icon>
                </button>
            </div>

            <!-- By Email -->
            <form class="space-y-2" @submit.prevent="addEmailShare">
                <label class="text-xs font-semibold text-on-surface-variant">{{ t('share.shareByEmail') }}</label>
                <div class="flex gap-2">
                    <input
                        v-model="email"
                        type="email"
                        required
                        :placeholder="t('share.emailPlaceholder')"
                        class="flex-1 rounded-lg border border-outline-variant bg-surface px-3 py-2 text-xs"
                    />
                    <select
                        v-model="emailPermission"
                        class="rounded-lg border border-outline-variant bg-surface px-2 py-2 text-xs"
                    >
                        <option value="viewer">{{ t('permissions.viewer') }}</option>
                        <option value="commenter">{{ t('permissions.commenter') }}</option>
                        <option value="editor">{{ t('permissions.editor') }}</option>
                    </select>
                    <button type="submit" class="px-3 py-2 rounded-lg bg-primary text-on-primary text-xs font-semibold">
                        {{ t('share.addShare') }}
                    </button>
                </div>
            </form>

            <!-- By Team (GitHub-style) -->
            <form v-if="teams.length" class="space-y-2" @submit.prevent="addTeamShare">
                <label class="text-xs font-semibold text-on-surface-variant">{{ t('share.shareByTeam') }}</label>
                <div class="flex gap-2">
                    <select
                        v-model="teamId"
                        required
                        class="flex-1 rounded-lg border border-outline-variant bg-surface px-3 py-2 text-xs"
                    >
                        <option value="">{{ t('share.selectTeam') }}</option>
                        <option v-for="team in teams" :key="team.id" :value="team.id">{{ team.name }}</option>
                    </select>
                    <select
                        v-model="teamPermission"
                        class="rounded-lg border border-outline-variant bg-surface px-2 py-2 text-xs"
                    >
                        <option value="viewer">{{ t('permissions.viewer') }}</option>
                        <option value="commenter">{{ t('permissions.commenter') }}</option>
                        <option value="editor">{{ t('permissions.editor') }}</option>
                    </select>
                    <button
                        type="submit"
                        class="px-3 py-2 rounded-lg bg-secondary text-on-secondary text-xs font-semibold"
                    >
                        {{ t('share.addShare') }}
                    </button>
                </div>
            </form>

            <!-- Public Link -->
            <div class="p-3.5 rounded-xl bg-surface-container-low border border-outline-variant/60 space-y-2">
                <div class="text-xs font-semibold text-on-surface">{{ t('share.publicLink') }}</div>
                <div class="flex gap-2">
                    <select
                        v-model="publicPermission"
                        class="rounded-lg border border-outline-variant bg-surface px-2.5 py-1.5 text-xs"
                    >
                        <option value="viewer">{{ t('permissions.viewer') }}</option>
                        <option value="commenter">{{ t('permissions.commenter') }}</option>
                        <option value="editor">{{ t('permissions.editor') }}</option>
                    </select>
                    <button
                        type="button"
                        class="flex-1 py-1.5 px-3 rounded-lg bg-primary text-on-primary text-xs font-semibold hover:bg-primary-container transition"
                        @click="createPublicLink"
                    >
                        {{ t('share.enablePublicLink') }}
                    </button>
                </div>
            </div>

            <!-- Active Shares -->
            <div class="space-y-2">
                <div class="text-xs font-semibold text-on-surface-variant">{{ t('share.activeShares') }}</div>
                <div v-if="!shares.length" class="text-xs text-on-surface-variant py-2">{{ t('share.noShares') }}</div>
                <div
                    v-for="s in shares"
                    :key="s.id"
                    class="flex items-center justify-between gap-2 p-2.5 rounded-lg border border-outline-variant/60 bg-surface text-xs"
                >
                    <div class="min-w-0 flex items-center gap-2">
                        <iconify-icon
                            :icon="
                                s.share_type === 'public_link'
                                    ? 'mdi:link-variant'
                                    : s.share_type === 'team'
                                      ? 'mdi:account-group'
                                      : 'mdi:email-outline'
                            "
                            class="text-base text-primary shrink-0"
                        ></iconify-icon>
                        <div class="min-w-0">
                            <div class="font-medium truncate">
                                {{
                                    s.share_type === 'public_link'
                                        ? s.public_url
                                        : s.share_type === 'team'
                                          ? s.team_name
                                          : s.grantee_email
                                }}
                            </div>
                        </div>
                        <PermissionBadge :permission="s.permission" />
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                        <button
                            v-if="s.share_type === 'public_link'"
                            type="button"
                            class="px-2 py-1 rounded bg-surface-container hover:bg-surface-container-high font-semibold"
                            @click="copyUrl(s)"
                        >
                            {{ copiedId === s.id ? t('share.copied') : t('share.copyLink') }}
                        </button>
                        <button
                            type="button"
                            class="px-2 py-1 rounded text-error hover:bg-error-container/50 font-semibold"
                            @click="revokeShare(s.id)"
                        >
                            {{ t('share.revoke') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
