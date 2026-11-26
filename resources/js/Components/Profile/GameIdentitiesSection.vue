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
    <section class="bg-app-sidebar p-6 rounded-2xl border border-app-border shadow-xl">
        <h2 class="text-lg font-bold mb-6 text-app-text">{{ t('settings.identities') }}</h2>

        <p v-if="gameAccounts.length === 0" class="text-sm text-app-muted italic mb-6">
            {{ t('settings.no_accounts') }}
        </p>

        <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
            <div
                v-for="acc in gameAccounts"
                :key="acc.id"
                class="p-4 bg-app-bg rounded-xl border border-app-border relative group"
            >
                <div v-if="editingId !== acc.id">
                    <p class="text-[10px] text-blue-500 font-black uppercase">{{ acc.game?.name }}</p>
                    <p class="text-lg font-bold text-app-text">{{ acc.in_game_name }}</p>
                    <p class="text-xs text-app-muted">
                        {{ t('common.rank_label') }} {{ acc.rank?.name }}
                    </p>
                    <div class="absolute top-3 right-3 flex space-x-2 opacity-0 group-hover:opacity-100 transition">
                        <button
                            type="button"
                            class="text-xs text-app-muted hover:text-app-text"
                            @click="startEdit(acc)"
                        >
                            {{ t('common.edit') }}
                        </button>
                        <button
                            type="button"
                            class="text-xs text-red-500 hover:text-red-400"
                            @click="deleteTargetId = acc.id"
                        >
                            {{ t('common.delete') }}
                        </button>
                    </div>
                </div>

                <form v-else class="space-y-2" @submit.prevent="submitUpdate">
                    <input
                        v-model="editForm.in_game_name"
                        type="text"
                        required
                        class="w-full bg-app-sidebar border border-app-border rounded text-xs text-app-text"
                    />
                    <InputError :message="editForm.errors.in_game_name" />

                    <select
                        v-model="editForm.rank_id"
                        required
                        class="w-full bg-app-sidebar border border-app-border rounded text-xs text-app-text"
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

                    <div class="flex space-x-3 pt-1">
                        <button
                            type="submit"
                            :disabled="editForm.processing"
                            class="text-xs text-emerald-500 font-bold uppercase"
                        >
                            {{ t('common.save') }}
                        </button>
                        <button
                            type="button"
                            class="text-xs text-app-muted uppercase"
                            @click="editingId = null"
                        >
                            {{ t('common.cancel') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <p class="text-xs text-app-muted mb-3 font-bold uppercase tracking-widest">
            {{ t('settings.add_account') }}
        </p>

        <form
            class="grid grid-cols-1 md:grid-cols-4 gap-3 bg-app-bg p-4 rounded-xl border border-app-border"
            @submit.prevent="createAccount"
        >
            <div>
                <select
                    v-model="gameForm.game_id"
                    required
                    class="w-full bg-app-sidebar border border-app-border rounded-lg text-xs text-app-text"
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
                    class="w-full bg-app-sidebar border border-app-border rounded-lg text-xs text-app-text disabled:opacity-50"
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
                    class="w-full bg-app-sidebar border border-app-border rounded-lg text-xs text-app-text"
                />
                <InputError :message="gameForm.errors.in_game_name" class="mt-1" />
            </div>

            <button
                type="submit"
                :disabled="gameForm.processing"
                class="bg-blue-600 hover:bg-blue-700 py-2 rounded-lg font-bold text-xs text-white uppercase transition self-start"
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
