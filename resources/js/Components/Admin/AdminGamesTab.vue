<script setup>
import { reactive, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useDebounceFn } from '@/Composables/useDebounce';
import ConfirmModal from '@/Components/Modals/ConfirmModal.vue';
import InputError from '@/Components/InputError.vue';

const { t } = useI18n();

const props = defineProps({
    games: { type: Array, default: () => [] },
    filters: { type: Object, required: true },
});

const emit = defineEmits(['filter-change']);

const search = ref(props.filters.game_search || '');
const deleteTarget = ref(null);
const rankInputs = reactive({});

const { debounced: emitSearch } = useDebounceFn((value) => {
    emit('filter-change', { game_search: value });
}, 300);

watch(search, (val) => emitSearch(val));

const gameForm = useForm({
    name: '',
    max_party_size: 5,
});

const addGame = () => {
    gameForm.post(route('admin.games.store'), {
        preserveScroll: true,
        onSuccess: () => gameForm.reset(),
    });
};

const confirmDeleteGame = () => {
    if (!deleteTarget.value) return;
    router.delete(route('admin.games.destroy', deleteTarget.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deleteTarget.value = null;
        },
    });
};

const addRank = (gameId) => {
    const name = (rankInputs[gameId] || '').trim();
    if (!name) return;

    router.post(
        route('admin.ranks.store', gameId),
        { name },
        {
            preserveScroll: true,
            onSuccess: () => {
                rankInputs[gameId] = '';
            },
        },
    );
};

const deleteRank = (rankId) => {
    router.delete(route('admin.ranks.destroy', rankId), { preserveScroll: true });
};
</script>

<template>
    <div class="space-y-6 pb-16">
        <div class="flex gap-4">
            <input
                v-model="search"
                type="text"
                :placeholder="t('admin.filters.search_games')"
                class="flex-1 max-w-md bg-app-surface border border-app-border rounded-xl text-sm text-app-text placeholder:text-app-muted"
            />
        </div>

        <form
            class="bg-app-surface p-6 rounded-2xl border border-app-border grid grid-cols-1 md:grid-cols-3 gap-4 items-end shadow-lg"
            @submit.prevent="addGame"
        >
            <div>
                <label class="text-[10px] text-app-muted uppercase font-black ml-1">
                    {{ t('admin.games.game_name') }}
                </label>
                <input
                    v-model="gameForm.name"
                    type="text"
                    required
                    class="w-full bg-app-bg border border-app-border rounded-lg mt-1 text-sm text-app-text"
                />
                <InputError :message="gameForm.errors.name" class="mt-1" />
            </div>
            <div>
                <label class="text-[10px] text-app-muted uppercase font-black ml-1">
                    {{ t('admin.games.party_size') }}
                </label>
                <input
                    v-model.number="gameForm.max_party_size"
                    type="number"
                    min="1"
                    max="100"
                    required
                    class="w-full bg-app-bg border border-app-border rounded-lg mt-1 text-sm text-app-text"
                />
                <InputError :message="gameForm.errors.max_party_size" class="mt-1" />
            </div>
            <button
                type="submit"
                :disabled="gameForm.processing"
                class="bg-blue-600 hover:bg-blue-700 text-white py-2.5 rounded-lg font-black text-xs uppercase transition"
            >
                {{ t('admin.games.add_game') }}
            </button>
        </form>

        <p v-if="games.length === 0" class="text-center text-app-muted italic py-8">
            {{ t('admin.games.no_games') }}
        </p>

        <div v-else class="grid grid-cols-1 gap-6">
            <div
                v-for="game in games"
                :key="game.id"
                class="bg-app-surface rounded-2xl border border-app-border overflow-hidden shadow-lg"
            >
                <div class="p-4 bg-app-bg/50 border-b border-app-border flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-black text-app-text uppercase">{{ game.name }}</h3>
                        <p class="text-[10px] text-app-muted font-bold uppercase tracking-widest">
                            {{ t('admin.games.size_label', { size: game.max_party_size }) }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="text-[10px] text-red-500 hover:text-red-400 font-bold uppercase underline transition"
                        @click="deleteTarget = game"
                    >
                        {{ t('common.delete') }}
                    </button>
                </div>

                <div class="p-6">
                    <p class="text-[10px] text-app-muted uppercase font-black mb-4 tracking-tighter">
                        {{ t('admin.games.registered_ranks') }}
                    </p>

                    <p v-if="!game.ranks?.length" class="text-xs text-app-muted italic mb-4">
                        {{ t('admin.games.no_ranks') }}
                    </p>

                    <div v-else class="flex flex-wrap gap-2 mb-6">
                        <div
                            v-for="rank in game.ranks"
                            :key="rank.id"
                            class="px-3 py-1 bg-app-bg border border-app-border rounded-full flex items-center group"
                        >
                            <span class="text-xs font-bold text-app-text">{{ rank.name }}</span>
                            <button
                                type="button"
                                class="ml-2 text-red-500/60 group-hover:text-red-500 transition font-black"
                                @click="deleteRank(rank.id)"
                            >
                                ×
                            </button>
                        </div>
                    </div>

                    <form class="flex gap-2" @submit.prevent="addRank(game.id)">
                        <input
                            v-model="rankInputs[game.id]"
                            type="text"
                            :placeholder="t('admin.games.rank_name')"
                            class="flex-1 bg-app-bg border border-app-border rounded-lg text-xs text-app-text placeholder:text-app-muted"
                        />
                        <button
                            type="submit"
                            class="bg-app-sidebar border border-app-border text-app-text px-4 py-1.5 rounded-lg text-[10px] font-black uppercase hover:bg-blue-600 hover:text-white hover:border-blue-600 transition"
                        >
                            {{ t('admin.games.add_rank') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <ConfirmModal
            :show="Boolean(deleteTarget)"
            :title="t('admin.games.delete_confirm_title')"
            :message="t('admin.games.delete_confirm_message', { name: deleteTarget?.name || '' })"
            :confirm-label="t('common.delete')"
            @close="deleteTarget = null"
            @confirm="confirmDeleteGame"
        />
    </div>
</template>
