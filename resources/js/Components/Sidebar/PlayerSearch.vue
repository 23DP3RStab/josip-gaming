<script setup>
import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import { useI18n } from 'vue-i18n';
import { useDebounceFn } from '@/Composables/useDebounce';

const { t } = useI18n();

const searchQuery = ref('');
const searchResults = ref([]);
const isSearching = ref(false);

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
</script>

<template>
    <section>
        <p class="text-[10px] text-app-muted uppercase font-black mb-2 tracking-widest">
            {{ t('sidebar.find_players') }}
        </p>
        <div class="relative">
            <input
                v-model="searchQuery"
                type="text"
                :placeholder="t('sidebar.search_players_placeholder')"
                class="w-full bg-app-bg border border-app-border rounded-lg text-xs placeholder:text-app-muted focus:ring-blue-500 text-app-text"
            />
            <span v-if="isSearching" class="absolute right-2.5 top-2 text-[10px] text-app-muted">...</span>

            <div
                v-if="searchResults.length > 0"
                class="absolute z-50 mt-1 w-full bg-app-surface rounded-lg shadow-2xl border border-app-border overflow-hidden"
            >
                <div
                    v-for="res in searchResults"
                    :key="res.id"
                    class="p-2 flex justify-between items-center hover:bg-app-bg border-b border-app-border last:border-0"
                >
                    <span class="text-xs font-bold text-app-text">{{ res.name }}</span>
                    <button
                        type="button"
                        class="text-[10px] bg-blue-600 px-2 py-1 rounded font-bold uppercase text-white hover:bg-blue-500 transition"
                        @click="sendFriendRequest(res.id)"
                    >
                        {{ t('sidebar.add_short') }}
                    </button>
                </div>
            </div>
        </div>
    </section>
</template>
