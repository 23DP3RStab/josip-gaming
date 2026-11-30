<script setup>
import { computed, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import ConfirmModal from '@/Components/Modals/ConfirmModal.vue';
import InputError from '@/Components/InputError.vue';

const { t } = useI18n();

const props = defineProps({
    gameAccounts: { type: Array, default: () => [] },
    availableGames: { type: Array, default: () => [] },
});

const gameForm = useForm({
    game_id: '',
    rank_id: '',
    in_game_name: '',
});

const selectedGameRanks = computed(() => {
    const game = props.availableGames.find((g) => g.id === gameForm.game_id);
    return game ? game.ranks : [];
});

watch(
    () => gameForm.game_id,
    () => {
        gameForm.rank_id = '';
    },
);

const createAccount = () => {
    gameForm.post(route('game-accounts.store'), {
        preserveScroll: true,
        onSuccess: () => gameForm.reset(),
    });
};

const editingId = ref(null);
const editForm = useForm({
    rank_id: '',
    in_game_name: '',
});

const startEdit = (acc) => {
    editingId.value = acc.id;
    editForm.rank_id = acc.rank_id;
    editForm.in_game_name = acc.in_game_name;
    editForm.clearErrors();
};

const submitUpdate = () => {
    editForm.patch(route('game-accounts.update', editingId.value), {
        preserveScroll: true,
        onSuccess: () => {
            editingId.value = null;
        },
    });
};

const deleteTargetId = ref(null);

const confirmDelete = () => {
    if (!deleteTargetId.value) return;
    router.delete(route('game-accounts.destroy', deleteTargetId.value), {
        preserveScroll: true,
        onFinish: () => {
            deleteTargetId.value = null;
        },
    });
};
</script>

<template>
    <section class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-sm">
        <h2 class="text-base font-bold mb-5 text-app-text">{{ t('settings.identities') }}</h2>

        <p v-if="gameAccounts.length === 0" class="text-sm text-app-muted italic mb-6">
            {{ t('settings.no_accounts') }}
        </p>

        <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
            <div
                v-for="acc in gameAccounts"
                :key="acc.id"
                class="p-4 bg-app-bg rounded-xl border border-app-border relative"
            >
                <div v-if="editingId !== acc.id" class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] text-blue-500 font-black uppercase tracking-wider">
                            {{ acc.game?.name }}
                        </p>
                        <p class="text-base font-bold text-app-text mt-0.5 truncate">{{ acc.in_game_name }}</p>
                        <p class="text-xs text-app-muted mt-0.5">
                            {{ t('common.rank_label') }} {{ acc.rank?.name }}
                        </p>
                    </div>

                    <div class="flex items-center gap-1 shrink-0">
                        <button
                            type="button"
                            class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-app-muted hover:bg-app-surface hover:text-app-text transition"
                            :title="t('common.edit')"
                            @click="startEdit(acc)"
                        >
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z" />
                            </svg>
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-app-muted hover:bg-red-500/15 hover:text-red-500 transition"
                            :title="t('common.delete')"
                            @click="deleteTargetId = acc.id"
                        >
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="3 6 5 6 21 6" />
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                            </svg>
                        </button>
                    </div>
                </div>

                <form v-else class="space-y-2.5" @submit.prevent="submitUpdate">
                    <input
                        v-model="editForm.in_game_name"
                        type="text"
                        required
                        class="w-full bg-app-surface border border-app-border rounded-lg text-xs text-app-text"
                    />
                    <InputError :message="editForm.errors.in_game_name" />

                    <select
                        v-model="editForm.rank_id"
                        required
                        class="w-full bg-app-surface border border-app-border rounded-lg text-xs text-app-text"
                    >
                        <option
                            v-for="rank in acc.game?.ranks || []"
                            :key="rank.id"
                            :value="rank.id"
                        >
                            {{ rank.name }}
                        </option>
                    </select>
                    <InputError :message="editForm.errors.rank_id" />

                    <div class="flex items-center gap-2 pt-1">
                        <button
                            type="submit"
                            :disabled="editForm.processing"
                            class="px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold uppercase transition"
                        >
                            {{ t('common.save') }}
                        </button>
                        <button
                            type="button"
                            class="px-3 py-1 rounded-lg border border-app-border text-xs text-app-muted hover:text-app-text uppercase transition"
                            @click="editingId = null"
                        >
                            {{ t('common.cancel') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <p class="text-[10px] text-app-muted mb-3 font-black uppercase tracking-widest">
            {{ t('settings.add_account') }}
        </p>

        <form
            class="grid grid-cols-1 md:grid-cols-4 gap-3 bg-app-bg p-4 rounded-xl border border-app-border items-start"
            @submit.prevent="createAccount"
        >
            <div>
                <select
                    v-model="gameForm.game_id"
                    required
                    class="w-full bg-app-surface border border-app-border rounded-lg text-xs text-app-text"
                >
                    <option value="" disabled>{{ t('common.game') }}</option>
                    <option v-for="game in availableGames" :key="game.id" :value="game.id">
                        {{ game.name }}
                    </option>
                </select>
                <InputError :message="gameForm.errors.game_id" class="mt-1" />
            </div>

            <div>
                <select
                    v-model="gameForm.rank_id"
                    required
                    :disabled="!gameForm.game_id"
                    class="w-full bg-app-surface border border-app-border rounded-lg text-xs text-app-text disabled:opacity-50"
                >
                    <option value="" disabled>{{ t('common.rank') }}</option>
                    <option v-for="rank in selectedGameRanks" :key="rank.id" :value="rank.id">
                        {{ rank.name }}
                    </option>
                </select>
                <InputError :message="gameForm.errors.rank_id" class="mt-1" />
            </div>

            <div>
                <input
                    v-model="gameForm.in_game_name"
                    type="text"
                    required
                    :placeholder="t('common.ign')"
                    class="w-full bg-app-surface border border-app-border rounded-lg text-xs text-app-text"
                />
                <InputError :message="gameForm.errors.in_game_name" class="mt-1" />
            </div>

            <button
                type="submit"
                :disabled="gameForm.processing"
                class="bg-blue-600 hover:bg-blue-700 py-2.5 rounded-lg font-bold text-xs text-white uppercase transition"
            >
                {{ t('common.add') }}
            </button>
        </form>

        <ConfirmModal
            :show="Boolean(deleteTargetId)"
            :title="t('settings.delete_account_title')"
            :message="t('settings.delete_account_confirm')"
            :confirm-label="t('common.delete')"
            @close="deleteTargetId = null"
            @confirm="confirmDelete"
        />
    </section>
</template>
