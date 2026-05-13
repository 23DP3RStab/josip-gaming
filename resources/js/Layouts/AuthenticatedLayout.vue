<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import { useQueueStore } from '@/Stores/queueStore';
import { useTabStore } from '@/Stores/tabStore';
import axios from 'axios';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
const page = usePage();
const queueStore = useQueueStore();
const tabStore = useTabStore();

const user = computed(() => page.props.auth.user);
const gameAccounts = computed(() => page.props.auth.gameAccounts);
const conversations = computed(() => page.props.auth.conversations);
const activeLobby = computed(() => page.props.auth.activeLobby);
const friends = computed(() => page.props.auth.friends);
const pendingRequests = computed(() => page.props.auth.pendingRequests);

const searchQuery = ref('');
const searchResults = ref([]);
const isSearching = ref(false);

watch(searchQuery, async (newVal) => {
    if (newVal.length < 2) {
        searchResults.value = [];
        return;
    }
    isSearching.value = true;
    const res = await axios.get(route('friends.search'), { params: { query: newVal } });
    searchResults.value = res.data;
    isSearching.value = false;
});

const sendFriendRequest = (userId) => {
    router.post(route('friends.request', userId), {}, {
        onSuccess: () => { searchQuery.value = ''; searchResults.value = []; }
    });
};

const acceptFriend = (id) => router.post(route('friends.accept', id));
const declineFriend = (id) => router.post(route('friends.decline', id));

const startChatWithFriend = (friendId) => {
    router.post(route('chat.private', friendId));
};

const languages = [
    { code: 'en', name: 'English' },
    { code: 'lv', name: 'Latvian' },
    { code: 'ru', name: 'Russian' },
    { code: 'de', name: 'German' },
];

const lobbySizes = [
    { value: 2, label: 'Duo (2 Players)' },
    { value: 3, label: 'Trio (3 Players)' },
    { value: 5, label: 'Full Team (5 Players)' },
];

const checkAndAddTab = () => {
    const currentConv = page.props.conversation;
    if (currentConv) {
        tabStore.addTab(currentConv);
    }
};

let globalPolling = null;

onMounted(() => {
    checkAndAddTab();
    globalPolling = setInterval(() => {
        router.reload({ only: ['auth'], preserveScroll: true, preserveState: true });
    }, 4000);
});

onUnmounted(() => clearInterval(globalPolling));
watch(() => page.url, checkAndAddTab);

const queueForm = ref({
    game_account_id: '',
    mood: 'casual',
    mic_required: false,
    language: 'en',
    lobby_size: 2
});

const toggleQueue = () => {
    if (activeLobby.value) {
        router.visit(route('chat.show', activeLobby.value.id));
        return;
    }
    if (queueStore.isInQueue) {
        router.post(route('queue.leave'), {}, { onSuccess: () => queueStore.stopQueue() });
    } else {
        router.post(route('queue.join'), queueForm.value, { onSuccess: () => queueStore.startQueue() });
    }
};

const handleCloseTab = (id) => {
    const isCurrentTab = route().current('chat.show', { conversation: id });
    tabStore.removeTab(id);
    if (isCurrentTab) {
        const nextTab = tabStore.openTabs[0];
        router.visit(nextTab ? route('chat.show', nextTab.id) : route('dashboard'));
    }
};

const openChat = (conv) => {
    tabStore.addTab(conv);
    router.visit(route('chat.show', conv.id));
};
</script>

<template>
    <div class="flex h-screen bg-gray-900 text-gray-100 overflow-hidden font-sans">

        <aside class="w-64 bg-gray-800 border-r border-gray-700 flex flex-col p-4 shadow-xl">
            <Link :href="route('dashboard')" class="mb-8 flex items-center space-x-2 hover:opacity-80 transition">
                <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center font-bold text-white">JG</div>
                <span class="text-xl font-black tracking-tight uppercase">Josip Gaming</span>
            </Link>

            <Link v-if="user.role === 'admin'" :href="route('admin.dashboard')"
                class="w-full mb-2 p-2 block text-center rounded-lg border border-blue-500/30 bg-blue-500/10 text-blue-500 text-[10px] font-black uppercase tracking-widest hover:bg-blue-500 hover:text-white transition">
                {{ t('sidebar.admin') }}
            </Link>

            <div class="flex-1 space-y-6 overflow-y-auto no-scrollbar pr-1">
                <button @click="toggleQueue"
                    :class="['w-full py-4 rounded-xl font-black text-xs transition-all shadow-lg uppercase',
                    activeLobby ? 'bg-indigo-600 border-2 border-indigo-400' :
                    (queueStore.isInQueue ? 'bg-red-500 animate-pulse' : 'bg-blue-600 hover:bg-blue-700')]">
                    <span v-if="activeLobby">{{ t('sidebar.in_lobby') }}</span>
                    <span v-else-if="queueStore.isInQueue">{{ t('sidebar.searching') }} {{ queueStore.formatTime(queueStore.timeElapsed) }}</span>
                    <span v-else>{{ t('sidebar.matchmaking') }}</span>
                </button>

                <div v-if="!activeLobby" class="space-y-4 p-3 bg-gray-900/50 rounded-lg border border-gray-700">
                    <p class="text-[10px] text-gray-500 uppercase font-bold tracking-widest">{{ t('sidebar.filters') }}</p>

                    <div>
                        <label class="text-[10px] text-gray-500 ml-1 uppercase">{{ t('sidebar.account') }}</label>
                        <select v-model="queueForm.game_account_id" class="w-full bg-gray-800 border-none rounded text-xs mt-1">
                            <option value="" disabled>{{ t('sidebar.select_profile') }}</option>
                            <option v-for="acc in gameAccounts" :key="acc.id" :value="acc.id">{{ acc.game.name }} ({{ acc.rank.name }})</option>
                        </select>
                    </div>

                    <div>
                        <label class="text-[10px] text-gray-500 ml-1 uppercase">{{ t('sidebar.mood') }}</label>
                        <select v-model="queueForm.mood" class="w-full bg-gray-800 border-none rounded text-xs mt-1">
                            <option value="casual">{{ t('sidebar.casual') }}</option>
                            <option value="competitive">{{ t('sidebar.competitive') }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="text-[10px] text-gray-500 ml-1 uppercase">{{ t('sidebar.language') }}</label>
                        <select v-model="queueForm.language" class="w-full bg-gray-800 border-none rounded text-xs mt-1">
                            <option v-for="lang in languages" :key="lang.code" :value="lang.code">{{ lang.name }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="text-[10px] text-gray-500 ml-1 uppercase">{{ t('sidebar.lobby_size') }}</label>
                        <select v-model="queueForm.lobby_size" class="w-full bg-gray-800 border-none rounded text-xs mt-1">
                            <option v-for="size in lobbySizes" :key="size.value" :value="size.value">{{ size.label }}</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-between px-1">
                        <span class="text-xs text-gray-400">{{ t('sidebar.mic_required') }}</span>
                        <input type="checkbox" v-model="queueForm.mic_required" class="rounded bg-gray-800 border-gray-600 text-blue-600 focus:ring-0" />
                    </div>
                </div>
            </div>
        </aside>

        <main class="flex-1 flex flex-col bg-gray-900 relative">
            <div class="h-10 bg-gray-800 flex items-center border-b border-gray-700 overflow-x-auto no-scrollbar">
                <div v-for="tab in tabStore.openTabs" :key="tab.id"
                    @click="router.visit(route('chat.show', tab.id))"
                    :class="['group flex items-center px-4 h-full border-r border-gray-700 text-sm cursor-pointer whitespace-nowrap',
                    route().current('chat.show', tab.id) ? 'bg-gray-900 text-blue-400 border-t-2 border-t-blue-500 font-bold' : 'text-gray-500 hover:bg-gray-700']">
                    <span>{{ tab.name }}</span>
                    <button @click.stop="handleCloseTab(tab.id)" class="ml-3 hover:text-red-500">×</button>
                </div>
            </div>
            <div class="flex-1 overflow-y-auto"><slot /></div>
        </main>

        <aside class="w-72 bg-gray-800 border-l border-gray-700 flex flex-col shadow-xl">
            <div class="flex-1 p-4 space-y-6 overflow-y-auto no-scrollbar">
                <section>
                    <p class="text-[10px] text-gray-500 uppercase font-black mb-2 tracking-widest">{{ t('sidebar.find_players') }}</p>
                    <div class="relative">
                        <input v-model="searchQuery" type="text" placeholder="Search..."
                               class="w-full bg-gray-900 border-none rounded-lg text-xs placeholder-gray-600 focus:ring-blue-500" />

                        <div v-if="searchResults.length > 0" class="absolute z-50 mt-1 w-full bg-gray-700 rounded-lg shadow-2xl border border-gray-600 overflow-hidden">
                            <div v-for="res in searchResults" :key="res.id" class="p-2 flex justify-between items-center hover:bg-gray-600 border-b border-gray-600 last:border-0">
                                <span class="text-xs font-bold">{{ res.name }}</span>
                                <button @click="sendFriendRequest(res.id)" class="text-[10px] bg-blue-600 px-2 py-1 rounded font-bold uppercase hover:bg-blue-500">{{ t('sidebar.add_short') }}</button>
                            </div>
                        </div>
                    </div>
                </section>

                <section v-if="pendingRequests.length > 0">
                    <p class="text-[10px] text-yellow-500 uppercase font-black mb-2 tracking-widest">{{ t('sidebar.requests') }}</p>
                    <div class="space-y-2">
                        <div v-for="req in pendingRequests" :key="req.id" class="p-2 bg-gray-900/50 rounded-lg border border-yellow-500/20 flex justify-between items-center">
                            <span class="text-xs font-bold">{{ req.user.name }}</span>
                            <div class="flex space-x-1">
                                <button @click="acceptFriend(req.id)" class="bg-green-600 p-1 rounded hover:bg-green-500">✓</button>
                                <button @click="declineFriend(req.id)" class="bg-red-600 p-1 rounded hover:bg-red-500">×</button>
                            </div>
                        </div>
                    </div>
                </section>

                <section v-if="activeLobby">
                    <p class="text-[10px] text-indigo-400 uppercase font-black mb-2 tracking-widest">{{ t('sidebar.active_match') }}</p>
                    <div @click="router.visit(route('chat.show', activeLobby.id))"
                        class="p-3 rounded-xl bg-indigo-600/20 border border-indigo-500 shadow-[0_0_15px_rgba(99,102,241,0.2)] cursor-pointer hover:bg-indigo-600/30 transition flex justify-between items-center">
                        <div>
                            <p class="text-sm font-black">{{ activeLobby.game_name }}</p>
                            <p class="text-[10px] text-indigo-300 font-bold uppercase">{{ t('chat.lobby') }}</p>
                        </div>
                        <span v-if="activeLobby.has_unread" class="w-2.5 h-2.5 bg-blue-500 rounded-full animate-pulse shadow-[0_0_8px_rgba(59,130,246,1)]"></span>
                    </div>
                </section>

                <section>
                    <p class="text-[10px] text-gray-500 uppercase font-bold mb-3 tracking-widest">{{ t('sidebar.recent') }}</p>
                    <div class="space-y-1">
                        <template v-for="conv in conversations" :key="conv.id">
                            <div v-if="!activeLobby || conv.id !== activeLobby.id"
                                @click="router.visit(route('chat.show', conv.id))"
                                class="p-2 rounded-lg hover:bg-gray-700 cursor-pointer flex justify-between items-center">
                                <span class="text-sm text-gray-300">{{ conv.game_name || 'Group Chat' }}</span>
                                <span v-if="conv.has_unread" class="w-2.5 h-2.5 bg-blue-500 rounded-full animate-pulse shadow-[0_0_8px_rgba(59,130,246,1)]"></span>
                            </div>
                        </template>
                    </div>
                </section>

                <section>
                    <p class="text-[10px] text-gray-500 uppercase font-black mb-3 tracking-widest">{{ t('sidebar.friends') }}</p>
                    <div class="space-y-2">
                        <div v-for="friend in friends" :key="friend.id" class="flex items-center justify-between group">
                            <div class="flex items-center space-x-2">
                                <div class="w-2 h-2 rounded-full bg-green-500"></div>
                                <span class="text-xs font-medium text-gray-300">{{ friend.name }}</span>
                            </div>
                            <button @click="startChatWithFriend(friend.id)" class="opacity-0 group-hover:opacity-100 text-[10px] text-blue-500 font-bold uppercase transition">{{ t('chat.message_placeholder') }}</button>
                        </div>
                    </div>
                </section>
            </div>

            <div class="p-4 bg-gray-900 border-t border-gray-700 flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-8 h-8 bg-blue-600 rounded-full flex items-center justify-center text-[10px] font-bold">{{ user.name.substring(0,2).toUpperCase() }}</div>
                    <div class="leading-tight">
                        <p class="text-xs font-bold">{{ user.name }}</p>
                        <p class="text-[9px] text-green-500 font-bold uppercase tracking-widest">{{ t('sidebar.online') }}</p>
                    </div>
                </div>
                <Link :href="route('profile.edit')" class="p-2 hover:bg-gray-800 rounded-lg text-gray-500 hover:text-white transition">⚙</Link>
            </div>
        </aside>
    </div>
</template>
