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

onMounted(() => {
    const savedTheme = localStorage.getItem('theme') || 'dark';
    document.documentElement.setAttribute('data-theme', savedTheme);
    checkAndAddTab();
});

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
    <div class="flex h-screen bg-app-bg text-app-text overflow-hidden font-sans transition-colors duration-300">

        <!-- LEFT PANEL -->
        <aside class="w-64 bg-app-sidebar border-r border-app-border flex flex-col p-4 shadow-xl">
            <Link :href="route('dashboard')" class="mb-8 flex items-center space-x-2 hover:opacity-80 transition">
                <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center font-bold text-white shadow-lg">JG</div>
                <span class="text-xl font-black tracking-tight uppercase text-app-text">Josip Gaming</span>
            </Link>

            <Link v-if="user.role === 'admin'" :href="route('admin.dashboard')"
                class="w-full mb-4 p-2 block text-center rounded-lg border border-blue-500/30 bg-blue-500/10 text-blue-500 text-[10px] font-black uppercase tracking-widest hover:bg-blue-500 hover:text-white transition">
                {{ t('sidebar.admin') }}
            </Link>

            <div class="flex-1 space-y-6 overflow-y-auto no-scrollbar pr-1">
                <button @click="toggleQueue"
                    :class="['w-full py-4 rounded-xl font-black text-xs transition-all shadow-lg uppercase',
                    activeLobby ? 'bg-indigo-600 border-2 border-indigo-400 text-white' :
                    (queueStore.isInQueue ? 'bg-red-500 animate-pulse text-white' : 'bg-blue-600 hover:bg-blue-700 text-white')]">
                    <span v-if="activeLobby">{{ t('sidebar.in_lobby') }}</span>
                    <span v-else-if="queueStore.isInQueue">{{ t('sidebar.searching') }} {{ queueStore.formatTime(queueStore.timeElapsed) }}</span>
                    <span v-else>{{ t('sidebar.matchmaking') }}</span>
                </button>

                <div v-if="!activeLobby" class="space-y-4 p-3 bg-app-bg/50 rounded-lg border border-app-border">
                    <p class="text-[10px] text-gray-500 uppercase font-bold tracking-widest">{{ t('sidebar.filters') }}</p>

                    <div>
                        <label class="text-[10px] text-gray-500 ml-1 uppercase">{{ t('sidebar.account') }}</label>
                        <select v-model="queueForm.game_account_id" class="w-full bg-app-sidebar border-none rounded text-xs mt-1 text-app-text">
                            <option value="" disabled>{{ t('sidebar.select_profile') }}</option>
                            <option v-for="acc in gameAccounts" :key="acc.id" :value="acc.id">{{ acc.game.name }} ({{ acc.rank.name }})</option>
                        </select>
                    </div>

                    <div>
                        <label class="text-[10px] text-gray-500 ml-1 uppercase">{{ t('sidebar.mood') }}</label>
                        <select v-model="queueForm.mood" class="w-full bg-app-sidebar border-none rounded text-xs mt-1 text-app-text">
                            <option value="casual">{{ t('sidebar.casual') }}</option>
                            <option value="competitive">{{ t('sidebar.competitive') }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="text-[10px] text-gray-500 ml-1 uppercase">{{ t('sidebar.language') }}</label>
                        <select v-model="queueForm.language" class="w-full bg-app-sidebar border-none rounded text-xs mt-1 text-app-text">
                            <option v-for="lang in languages" :key="lang.code" :value="lang.code">{{ lang.name }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="text-[10px] text-gray-500 ml-1 uppercase">{{ t('sidebar.lobby_size') }}</label>
                        <select v-model="queueForm.lobby_size" class="w-full bg-app-sidebar border-none rounded text-xs mt-1 text-app-text">
                            <option v-for="size in lobbySizes" :key="size.value" :value="size.value">{{ size.label }}</option>
                        </select>
                    </div>

                    <div class="flex items-center justify-between px-1">
                        <span class="text-xs text-gray-500">{{ t('sidebar.mic_required') }}</span>
                        <input type="checkbox" v-model="queueForm.mic_required" class="rounded bg-app-sidebar border-app-border text-blue-600 focus:ring-0" />
                    </div>
                </div>
            </div>
        </aside>

        <main class="flex-1 flex flex-col bg-app-bg relative">
            <div class="h-10 bg-app-sidebar flex items-center border-b border-app-border overflow-x-auto no-scrollbar shadow-sm">
                <div v-for="tab in tabStore.openTabs" :key="tab.id"
                    @click="router.visit(route('chat.show', tab.id))"
                    :class="['group flex items-center px-4 h-full border-r border-app-border text-xs cursor-pointer whitespace-nowrap transition',
                    route().current('chat.show', tab.id) ? 'bg-app-bg text-blue-500 border-t-2 border-t-blue-500 font-bold' : 'text-gray-500 hover:bg-app-bg/50']">
                    <span>{{ tab.name }}</span>
                    <button @click.stop="handleCloseTab(tab.id)" class="ml-3 opacity-0 group-hover:opacity-100 hover:text-red-500 transition">×</button>
                </div>
            </div>
            <div class="flex-1 overflow-y-auto"><slot /></div>
        </main>

        <aside class="w-72 bg-app-sidebar border-l border-app-border flex flex-col shadow-xl">
            <div class="flex-1 p-4 space-y-6 overflow-y-auto no-scrollbar">
                <section>
                    <p class="text-[10px] text-gray-500 uppercase font-black mb-2 tracking-widest">{{ t('sidebar.find_players') }}</p>
                    <div class="relative">
                        <input v-model="searchQuery" type="text" placeholder="Search..."
                               class="w-full bg-app-bg border-none rounded-lg text-xs placeholder-gray-600 focus:ring-blue-500 text-app-text" />
                        <div v-if="searchResults.length > 0" class="absolute z-50 mt-1 w-full bg-app-sidebar rounded-lg shadow-2xl border border-app-border overflow-hidden">
                            <div v-for="res in searchResults" :key="res.id" class="p-2 flex justify-between items-center hover:bg-app-bg border-b border-app-border last:border-0">
                                <span class="text-xs font-bold text-app-text">{{ res.name }}</span>
                                <button @click="sendFriendRequest(res.id)" class="text-[10px] bg-blue-600 px-2 py-1 rounded font-bold uppercase text-white hover:bg-blue-500 transition">{{ t('sidebar.add_short') }}</button>
                            </div>
                        </div>
                    </div>
                </section>

                <section v-if="pendingRequests.length > 0">
                    <p class="text-[10px] text-yellow-500 uppercase font-black mb-2 tracking-widest">{{ t('sidebar.requests') }}</p>
                    <div class="space-y-2">
                        <div v-for="req in pendingRequests" :key="req.id" class="p-2 bg-app-bg rounded-lg border border-yellow-500/20 flex justify-between items-center">
                            <span class="text-xs font-bold text-app-text">{{ req.user.name }}</span>
                            <div class="flex space-x-1">
                                <button @click="acceptFriend(req.id)" class="bg-green-600 p-1 rounded text-white hover:bg-green-500 transition">✓</button>
                                <button @click="declineFriend(req.id)" class="bg-red-600 p-1 rounded text-white hover:bg-red-500 transition">×</button>
                            </div>
                        </div>
                    </div>
                </section>

                <section v-if="activeLobby">
                    <p class="text-[10px] text-indigo-400 uppercase font-black mb-2 tracking-widest">{{ t('sidebar.active_match') }}</p>
                    <div @click="router.visit(route('chat.show', activeLobby.id))"
                        class="p-3 rounded-xl bg-indigo-600/10 border border-indigo-500/50 cursor-pointer hover:bg-indigo-600/20 transition flex justify-between items-center group">
                        <div>
                            <p class="text-sm font-black text-app-text group-hover:text-indigo-400">{{ activeLobby.game_name }}</p>
                            <p class="text-[10px] text-indigo-500 font-bold uppercase">{{ t('chat.lobby') }}</p>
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
                                class="p-2 rounded-lg hover:bg-app-bg cursor-pointer flex justify-between items-center transition group">
                                <span class="text-sm text-gray-500 group-hover:text-app-text">{{ conv.game_name || 'Group Chat' }}</span>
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
                                <span class="text-xs font-medium text-gray-500 group-hover:text-app-text">{{ friend.name }}</span>
                            </div>
                            <button @click="startChatWithFriend(friend.id)" class="opacity-0 group-hover:opacity-100 text-[10px] text-blue-500 font-bold uppercase transition hover:text-blue-400">{{ t('chat.message_placeholder') }}</button>
                        </div>
                    </div>
                </section>
            </div>

            <div class="p-4 bg-app-bg border-t border-app-border flex items-center justify-between shadow-lg">
                <div class="flex items-center space-x-3">
                    <div class="w-8 h-8 bg-blue-600 rounded-full flex items-center justify-center text-[10px] font-bold text-white shadow-md">{{ user.name.substring(0,2).toUpperCase() }}</div>
                    <div class="leading-tight">
                        <p class="text-xs font-bold text-app-text">{{ user.name }}</p>
                        <p class="text-[9px] text-green-500 font-bold uppercase tracking-widest">{{ t('sidebar.online') }}</p>
                    </div>
                </div>
                <Link :href="route('profile.edit')" class="p-2 hover:bg-app-sidebar rounded-lg text-gray-500 hover:text-app-text transition">⚙</Link>
            </div>
        </aside>
    </div>
</template>
