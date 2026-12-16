<script setup>
import { nextTick, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import { useI18n } from 'vue-i18n';
import { useDebounceFn } from '@/Composables/useDebounce';

const { t } = useI18n();

const props = defineProps({
    initialFilters: { type: Object, default: null },
    disabled: { type: Boolean, default: false },
});

const isOpen = ref(false);
const searchInput = ref(null);
const query = ref('');
const loading = ref(false);
const invitingId = ref(null);
const errorMessage = ref('');

const mode = ref('browse');
const friends = ref([]);
const onlinePlayers = ref([]);
const results = ref([]);

const fetchCandidates = async (searchText = '') => {
    loading.value = true;
    errorMessage.value = '';
    try {
        const { data } = await axios.get(route('party.search-players'), {
            params: { query: searchText.trim() },
        });
        mode.value = data.mode || 'browse';
        friends.value = data.friends || [];
        onlinePlayers.value = data.online_players || [];
        results.value = data.results || [];
    } catch (error) {
        console.error('Party player search failed', error);
    } finally {
        loading.value = false;
    }
};

const { debounced: debouncedFetch } = useDebounceFn((val) => {
    fetchCandidates(val);
}, 250);

watch(query, (val) => {
    if (!isOpen.value) return;
    if (val.trim() === '') {
        fetchCandidates('');
        return;
    }
    debouncedFetch(val);
});

const toggleOpen = () => {
    if (props.disabled) return;
    isOpen.value = !isOpen.value;
    errorMessage.value = '';

    if (isOpen.value) {
        query.value = '';
        fetchCandidates('');
        nextTick(() => {
            searchInput.value?.focus();
        });
    }
};

const invitePlayer = (player) => {
    if (!player || player.is_busy || invitingId.value) return;
    invitingId.value = player.id;
    errorMessage.value = '';

    const payload = props.initialFilters
        ? {
              user_id: player.id,
              game_account_id: props.initialFilters.game_account_id || null,
              mood: props.initialFilters.mood,
              language: props.initialFilters.language,
              lobby_size: props.initialFilters.lobby_size >= 3 ? props.initialFilters.lobby_size : 5,
              mic_required: Boolean(props.initialFilters.mic_required),
              trusted_only: Boolean(props.initialFilters.trusted_only),
              strict_rank: Boolean(props.initialFilters.strict_rank),
          }
        : { user_id: player.id };

    router.post(route('party.invite'), payload, {
        preserveScroll: true,
        onSuccess: () => {
            friends.value = friends.value.filter((u) => u.id !== player.id);
            onlinePlayers.value = onlinePlayers.value.filter((u) => u.id !== player.id);
            results.value = results.value.filter((u) => u.id !== player.id);
            if (props.initialFilters) {
                isOpen.value = false;
            }
        },
        onError: (errors) => {
            errorMessage.value = Object.values(errors)[0] || '';
        },
        onFinish: () => {
            invitingId.value = null;
        },
    });
};

const statusDotClass = (status) => {
    if (status === 'online') return 'bg-emerald-500';
    if (status === 'dnd') return 'bg-red-500';
    return 'border border-app-muted/70 bg-transparent';
};
</script>

<template>
    <div class="space-y-2">
        <button
            type="button"
            :disabled="disabled"
            :class="[
                'w-full py-2 px-3 rounded-xl border text-xs font-black uppercase tracking-wider flex items-center justify-center gap-1.5 transition disabled:opacity-50',
                isOpen
                    ? 'bg-indigo-600/15 border-indigo-500/50 text-indigo-400'
                    : 'bg-app-bg hover:bg-indigo-600/10 border-app-border hover:border-indigo-500/40 text-app-text',
            ]"
            @click="toggleOpen"
        >
            <span class="text-sm leading-none font-black">{{ isOpen ? '×' : '+' }}</span>
            <span>{{ isOpen ? t('common.close') : t('party.invite_player_btn') }}</span>
        </button>

        <div
            v-if="isOpen"
            class="p-2.5 rounded-xl bg-app-bg border border-indigo-500/35 space-y-2 shadow-sm"
        >
            <!-- Search Input -->
            <div class="relative">
                <svg
                    class="w-3.5 h-3.5 text-app-muted absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"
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
                    ref="searchInput"
                    v-model="query"
                    type="text"
                    :placeholder="t('party.search_player_placeholder')"
                    class="w-full pl-8 pr-6 py-1.5 bg-app-surface border border-app-border rounded-lg text-[11px] text-app-text placeholder:text-app-muted focus:border-indigo-500 focus:ring-indigo-500"
                />

                <button
                    v-if="query"
                    type="button"
                    class="absolute right-2 top-1/2 -translate-y-1/2 text-xs text-app-muted hover:text-app-text"
                    :aria-label="t('common.close')"
                    @click="query = ''"
                >
                    ×
                </button>
            </div>

            <p v-if="errorMessage" class="text-[10px] text-red-400 leading-snug">
                {{ errorMessage }}
            </p>

            <p v-if="loading" class="text-[11px] text-app-muted text-center py-2">
                ...
            </p>

            <div v-else class="max-h-48 overflow-y-auto custom-scrollbar space-y-2.5 pr-0.5">
                <!-- Search Results Mode -->
                <template v-if="mode === 'search'">
                    <p
                        v-if="results.length === 0"
                        class="text-[11px] text-app-muted text-center py-2 italic"
                    >
                        {{ t('party.no_players_found') }}
                    </p>

                    <div v-else class="space-y-1">
                        <div
                            v-for="player in results"
                            :key="player.id"
                            class="px-2 py-1.5 rounded-lg bg-app-surface border border-app-border flex items-center justify-between gap-1.5"
                        >
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span :class="['w-2 h-2 rounded-full shrink-0', statusDotClass(player.status)]" />
                                <span class="text-[11px] font-bold text-app-text truncate">
                                    {{ player.name }}
                                </span>
                                <span
                                    v-if="player.is_friend"
                                    class="px-1 py-0.5 rounded bg-blue-500/15 text-blue-400 text-[8px] font-black uppercase shrink-0"
                                >
                                    {{ t('party.friend_tag') }}
                                </span>
                            </div>

                            <span
                                v-if="player.is_busy"
                                class="px-1.5 py-0.5 rounded bg-app-bg border border-app-border text-[9px] font-bold text-app-muted uppercase shrink-0"
                            >
                                {{ t('party.busy_tag') }}
                            </span>
                            <button
                                v-else
                                type="button"
                                :disabled="invitingId === player.id"
                                class="px-2 py-0.5 rounded-md bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-black uppercase transition shrink-0 disabled:opacity-50"
                                @click="invitePlayer(player)"
                            >
                                {{ t('party.invite_btn') }}
                            </button>
                        </div>
                    </div>
                </template>

                <!-- Default Browse Mode (Friends + Online Players) -->
                <template v-else>
                    <div v-if="friends.length > 0" class="space-y-1">
                        <p class="text-[9px] font-black uppercase tracking-widest text-app-muted px-0.5">
                            {{ t('sidebar.friends') }}
                        </p>
                        <div
                            v-for="player in friends"
                            :key="player.id"
                            class="px-2 py-1.5 rounded-lg bg-app-surface border border-app-border flex items-center justify-between gap-1.5"
                        >
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span :class="['w-2 h-2 rounded-full shrink-0', statusDotClass(player.status)]" />
                                <span class="text-[11px] font-bold text-app-text truncate">
                                    {{ player.name }}
                                </span>
                            </div>

                            <span
                                v-if="player.is_busy"
                                class="px-1.5 py-0.5 rounded bg-app-bg border border-app-border text-[9px] font-bold text-app-muted uppercase shrink-0"
                            >
                                {{ t('party.busy_tag') }}
                            </span>
                            <button
                                v-else
                                type="button"
                                :disabled="invitingId === player.id"
                                class="px-2 py-0.5 rounded-md bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-black uppercase transition shrink-0 disabled:opacity-50"
                                @click="invitePlayer(player)"
                            >
                                {{ t('party.invite_btn') }}
                            </button>
                        </div>
                    </div>

                    <div v-if="onlinePlayers.length > 0" class="space-y-1">
                        <p class="text-[9px] font-black uppercase tracking-widest text-emerald-500 px-0.5">
                            {{ t('party.online_players_section') }}
                        </p>
                        <div
                            v-for="player in onlinePlayers"
                            :key="player.id"
                            class="px-2 py-1.5 rounded-lg bg-app-surface border border-app-border flex items-center justify-between gap-1.5"
                        >
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span :class="['w-2 h-2 rounded-full shrink-0', statusDotClass(player.status)]" />
                                <span class="text-[11px] font-bold text-app-text truncate">
                                    {{ player.name }}
                                </span>
                            </div>

                            <span
                                v-if="player.is_busy"
                                class="px-1.5 py-0.5 rounded bg-app-bg border border-app-border text-[9px] font-bold text-app-muted uppercase shrink-0"
                            >
                                {{ t('party.busy_tag') }}
                            </span>
                            <button
                                v-else
                                type="button"
                                :disabled="invitingId === player.id"
                                class="px-2 py-0.5 rounded-md bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-black uppercase transition shrink-0 disabled:opacity-50"
                                @click="invitePlayer(player)"
                            >
                                {{ t('party.invite_btn') }}
                            </button>
                        </div>
                    </div>

                    <p
                        v-if="friends.length === 0 && onlinePlayers.length === 0"
                        class="text-[11px] text-app-muted text-center py-2 italic"
                    >
                        {{ t('party.browse_empty_hint') }}
                    </p>
                </template>
            </div>
        </div>
    </div>
</template>
