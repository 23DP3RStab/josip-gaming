<script setup>
import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import { useI18n } from 'vue-i18n';
import { useDebounceFn } from '@/Composables/useDebounce';
import ConfirmModal from '@/Components/Modals/ConfirmModal.vue';

const { t } = useI18n();

const searchQuery = ref('');
const searchResults = ref([]);
const isSearching = ref(false);
const blockTarget = ref(null);

const fetchPlayers = async (query) => {
    const trimmed = query.trim();
    if (trimmed.length < 2) {
        searchResults.value = [];
        isSearching.value = false;
        return;
    }

    isSearching.value = true;
    try {
        const { data } = await axios.get(route('friends.search'), { params: { query: trimmed } });
        searchResults.value = data;
    } catch (error) {
        console.error('Player search failed', error);
        searchResults.value = [];
    } finally {
        isSearching.value = false;
    }
};

const { debounced: debouncedSearch } = useDebounceFn(fetchPlayers, 300);

watch(searchQuery, (val) => {
    if (val.trim().length < 2) {
        searchResults.value = [];
        return;
    }
    debouncedSearch(val);
});

const sendFriendRequest = (userId) => {
    router.post(
        route('friends.request', userId),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                searchQuery.value = '';
                searchResults.value = [];
            },
        },
    );
};

const confirmBlock = () => {
    if (!blockTarget.value) return;
    const targetId = blockTarget.value.id;
    blockTarget.value = null;
    router.post(
        route('blocks.store', targetId),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                searchResults.value = searchResults.value.filter((u) => u.id !== targetId);
            },
        },
    );
};
</script>

<template>
    <section>
        <p class="text-[10px] text-app-muted uppercase font-black mb-2 tracking-widest">
            {{ t('sidebar.find_players') }}
        </p>
        <div class="relative">
            <svg
                class="w-3.5 h-3.5 text-app-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2.2"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <circle cx="11" cy="11" r="8" />
                <path d="m21 21-4.3-4.3" />
            </svg>

            <input
                v-model="searchQuery"
                type="text"
                :placeholder="t('sidebar.search_players_placeholder')"
                class="w-full pl-8 pr-7 py-2 bg-app-surface border border-app-border rounded-xl text-xs placeholder:text-app-muted focus:border-blue-500 focus:ring-blue-500 text-app-text"
            />
            <span v-if="isSearching" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] text-app-muted">
                ...
            </span>

            <div
                v-if="searchResults.length > 0"
                class="absolute z-50 mt-1.5 w-full bg-app-surface rounded-xl shadow-2xl border border-app-border overflow-hidden"
            >
                <div
                    v-for="res in searchResults"
                    :key="res.id"
                    class="px-3 py-2 flex justify-between items-center gap-1.5 hover:bg-app-bg border-b border-app-border last:border-0 transition"
                >
                    <span class="text-xs font-bold text-app-text truncate">{{ res.name }}</span>
                    <div class="flex items-center gap-1 shrink-0">
                        <button
                            type="button"
                            class="text-[10px] bg-blue-600 px-2.5 py-1 rounded-lg font-bold uppercase text-white hover:bg-blue-500 transition"
                            @click="sendFriendRequest(res.id)"
                        >
                            + {{ t('sidebar.add_short') }}
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center justify-center w-6 h-6 rounded-lg text-app-muted hover:bg-red-500/15 hover:text-red-500 transition"
                            :title="t('blocks.block_user')"
                            @click="blockTarget = res"
                        >
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9" />
                                <line x1="5.6" y1="5.6" x2="18.4" y2="18.4" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <ConfirmModal
            :show="Boolean(blockTarget)"
            :title="t('blocks.confirm_title', { name: blockTarget?.name || '' })"
            :message="t('blocks.confirm_message')"
            :confirm-label="t('blocks.block_user')"
            @close="blockTarget = null"
            @confirm="confirmBlock"
        />
    </section>
</template>
