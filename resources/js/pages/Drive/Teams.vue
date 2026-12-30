<script setup lang="ts">
import { reactive, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import DriveLayout from '@/layouts/DriveLayout.vue';
import type { Team } from '@/types';

defineProps<{
    teams: Team[];
    maxTeams: number | null;
    maxTeamMembers: number | null;
}>();

const { t } = useI18n();
const showCreate = ref(false);

const createForm = useForm({
    name: '',
    description: '',
});

const memberEmails = reactive<Record<number, string>>({});
const memberRoles = reactive<Record<number, 'member' | 'maintainer'>>({});

function createTeam() {
    createForm.post(route('drive.teams.store'), {
        onSuccess: () => {
            createForm.reset();
            showCreate.value = false;
        },
    });
}

function addMember(teamId: number) {
    const email = memberEmails[teamId];
    if (!email) return;
    router.post(
        route('drive.teams.members.store', teamId),
        { email, role: memberRoles[teamId] || 'member' },
        {
            onSuccess: () => {
                memberEmails[teamId] = '';
            },
        }
    );
}

function removeMember(teamId: number, userId: number) {
    router.delete(route('drive.teams.members.destroy', [teamId, userId]));
}

function deleteTeam(team: Team) {
    if (confirm(`Remover o Team "${team.name}"?`)) {
        router.delete(route('drive.teams.destroy', team.id));
    }
}
</script>

<template>
    <DriveLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="font-display text-2xl font-bold">{{ t('nav.teams') }}</h1>
                    <p class="text-xs text-on-surface-variant">
                        Gerencie equipes estilo GitHub — adicione ou remova membros sem precisar reconvidar pasta por
                        pasta.
                        <span v-if="maxTeams !== null" class="font-mono">(Limite do plano: {{ maxTeams }} Teams)</span>
                    </p>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-primary text-on-primary text-xs font-semibold hover:bg-primary-container transition"
                    @click="showCreate = !showCreate"
                >
                    <iconify-icon icon="mdi:plus" class="text-base"></iconify-icon>
                    Novo Team
                </button>
            </div>

            <form
                v-if="showCreate"
                class="rounded-2xl bg-surface-container-lowest border border-outline-variant p-5 space-y-3"
                @submit.prevent="createTeam"
            >
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input
                        v-model="createForm.name"
                        type="text"
                        required
                        placeholder="Nome do Team (ex: Engenharia)"
                        class="rounded-lg border border-outline-variant bg-surface px-3 py-2 text-sm"
                    />
                    <input
                        v-model="createForm.description"
                        type="text"
                        placeholder="Descrição (opcional)"
                        class="rounded-lg border border-outline-variant bg-surface px-3 py-2 text-sm"
                    />
                </div>
                <div class="flex justify-end gap-2">
                    <button
                        type="button"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold text-on-surface-variant"
                        @click="showCreate = false"
                    >
                        {{ t('drive.cancel') }}
                    </button>
                    <button
                        type="submit"
                        :disabled="createForm.processing"
                        class="px-4 py-1.5 rounded-lg bg-primary text-on-primary text-xs font-semibold"
                    >
                        Criar Team
                    </button>
                </div>
            </form>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div
                    v-for="team in teams"
                    :key="team.id"
                    class="rounded-2xl bg-surface-container-lowest border border-outline-variant/70 p-5 space-y-4"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-display font-semibold text-base flex items-center gap-2">
                                <iconify-icon icon="mdi:account-group" class="text-primary text-lg"></iconify-icon>
                                {{ team.name }}
                            </h2>
                            <p v-if="team.description" class="text-xs text-on-surface-variant mt-0.5">
                                {{ team.description }}
                            </p>
                            <div class="text-[11px] font-mono text-on-surface-variant mt-1">
                                {{ team.members_count }} membros • {{ team.shares_count }} compartilhamentos
                            </div>
                        </div>
                        <button
                            v-if="team.is_owner"
                            type="button"
                            class="p-1.5 rounded-lg text-on-surface-variant hover:text-error hover:bg-error-container/40"
                            @click="deleteTeam(team)"
                        >
                            <iconify-icon icon="mdi:delete-outline" class="text-lg"></iconify-icon>
                        </button>
                    </div>

                    <div class="space-y-2">
                        <div
                            v-for="member in team.members"
                            :key="member.id"
                            class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg bg-surface-container-low text-xs"
                        >
                            <div class="min-w-0">
                                <div class="font-semibold truncate">{{ member.name }}</div>
                                <div class="text-[11px] text-on-surface-variant truncate">{{ member.email }}</div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span
                                    class="px-2 py-0.5 rounded bg-surface-variant text-on-surface-variant text-[10px] font-semibold"
                                >
                                    {{ member.role }}
                                </span>
                                <button
                                    v-if="team.is_owner"
                                    type="button"
                                    class="text-error hover:underline text-[11px]"
                                    @click="removeMember(team.id, member.id)"
                                >
                                    Remover
                                </button>
                            </div>
                        </div>
                    </div>

                    <form
                        v-if="team.is_owner"
                        class="flex gap-2 pt-2 border-t border-outline-variant/50"
                        @submit.prevent="addMember(team.id)"
                    >
                        <input
                            v-model="memberEmails[team.id]"
                            type="email"
                            required
                            placeholder="E-mail do usuário cadastrado"
                            class="flex-1 rounded-lg border border-outline-variant bg-surface px-3 py-1.5 text-xs"
                        />
                        <select
                            v-model="memberRoles[team.id]"
                            class="rounded-lg border border-outline-variant bg-surface px-2 py-1.5 text-xs"
                        >
                            <option value="member">Member</option>
                            <option value="maintainer">Maintainer</option>
                        </select>
                        <button
                            type="submit"
                            class="px-3 py-1.5 rounded-lg bg-secondary text-on-secondary text-xs font-semibold"
                        >
                            Adicionar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </DriveLayout>
</template>
