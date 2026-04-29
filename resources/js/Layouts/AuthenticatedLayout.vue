<script setup>
import { ref, computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import { useQueueStore } from '@/Stores/queueStore';
import { useTabStore } from '@/Stores/tabStore';

const page = usePage();
const queueStore = useQueueStore();
const tabStore = useTabStore();

const user = computed(() => page.props.auth.user);
const gameAccounts = computed(() => page.props.auth.gameAccounts);
const conversations = computed(() => page.props.auth.conversations);
const activeLobby = computed(() => page.props.auth.activeLobby);

const queueForm = ref({
    game_account_id: '',
    mood: 'casual',
    mic_required: false,
    language: 'en',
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

const openChat = (conv) => {
    tabStore.addTab(conv);
    router.visit(route('chat.show', conv.id));
};

const handleCloseTab = (id) => {
    const isCurrentTab = route().current('chat.show', { conversation: id });
    tabStore.removeTab(id);
    if (isCurrentTab) {
        const nextTab = tabStore.openTabs[0];
        router.visit(nextTab ? route('chat.show', nextTab.id) : route('dashboard'));
    }
};
</script>

<template>
    <div class="flex h-screen bg-gray-900 text-gray-100 overflow-hidden font-sans">

        <aside class="w-64 bg-gray-800 border-r border-gray-700 flex flex-col p-4 shadow-xl">
            <div class="mb-8 flex items-center space-x-2">
                <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center font-bold">JG</div>
                <span class="text-xl font-black tracking-tight uppercase">Josip Gaming</span>
            </div>

            <div class="flex-1 space-y-6">
                <button @click="toggleQueue"
                    :class="['w-full py-4 rounded-xl font-black text-xs transition-all shadow-lg',
                    activeLobby ? 'bg-indigo-600 border-2 border-indigo-400' :
                    (queueStore.isInQueue ? 'bg-red-500 animate-pulse' : 'bg-blue-600 hover:bg-blue-700')]">
                    <span v-if="activeLobby">GO TO LOBBY</span>
                    <span v-else-if="queueStore.isInQueue">SEARCHING... {{ queueStore.formatTime(queueStore.timeElapsed) }}</span>
                    <span v-else>START MATCHMAKING</span>
                </button>

                <div class="space-y-4 p-3 bg-gray-900/50 rounded-lg border border-gray-700">
                    <p class="text-[10px] text-gray-500 uppercase font-bold tracking-widest">Filters</p>
                    <select v-model="queueForm.game_account_id" class="w-full bg-gray-800 border-none rounded text-xs">
                        <option value="" disabled>Select Account</option>
                        <option v-for="acc in gameAccounts" :key="acc.id" :value="acc.id">{{ acc.game_name }}</option>
                    </select>
                    <select v-model="queueForm.mood" class="w-full bg-gray-800 border-none rounded text-xs">
                        <option value="casual">Casual</option>
                        <option value="competitive">Competitive</option>
                    </select>
                    <div class="flex items-center justify-between px-1">
                        <span class="text-xs text-gray-400">Mic Required</span>
                        <input type="checkbox" v-model="queueForm.mic_required" class="rounded bg-gray-800 border-gray-600 text-blue-600" />
                    </div>
                </div>
            </div>
        </aside>

        <main class="flex-1 flex flex-col bg-gray-900 relative">
            <div class="h-10 bg-gray-800 flex items-center border-b border-gray-700 overflow-x-auto no-scrollbar">
                <div v-for="tab in tabStore.openTabs" :key="tab.id"
                    :class="['group flex items-center px-4 h-full border-r border-gray-700 text-sm cursor-pointer whitespace-nowrap',
                    route().current('chat.show', tab.id) ? 'bg-gray-900 text-blue-400 border-t-2 border-t-blue-500 font-bold' : 'text-gray-500 hover:bg-gray-700']">
                    <span @click="router.visit(route('chat.show', tab.id))">{{ tab.name }}</span>
                    <button @click.stop="handleCloseTab(tab.id)" class="ml-3 opacity-0 group-hover:opacity-100 hover:text-red-500">×</button>
                </div>
            </div>
            <div class="flex-1 overflow-y-auto"><slot /></div>
        </main>

        <aside class="w-72 bg-gray-800 border-l border-gray-700 flex flex-col shadow-xl">
            <div class="flex-1 p-4 space-y-8 overflow-y-auto">
                <section>
                    <p class="text-[10px] text-gray-500 uppercase font-bold mb-4 tracking-widest">Chats</p>
                    <div class="space-y-1">
                        <div v-for="conv in conversations" :key="conv.id" @click="openChat(conv)"
                            class="p-2 rounded-lg hover:bg-gray-700 cursor-pointer transition flex justify-between items-center">
                            <span class="text-sm">{{ conv.game_name || 'Group Chat' }}</span>
                            <span v-if="conv.has_unread" class="w-2 h-2 bg-blue-500 rounded-full animate-pulse shadow-[0_0_8px_rgba(59,130,246,0.8)]"></span>
                        </div>
                    </div>
                </section>
                <section>
                    <p class="text-[10px] text-gray-500 uppercase font-bold mb-4 tracking-widest">Friends</p>
                    <p class="text-[11px] text-gray-600 italic">No friends</p>
                </section>
            </div>

            <div class="p-4 bg-gray-900 border-t border-gray-700 flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="w-8 h-8 bg-blue-600 rounded-full flex items-center justify-center text-[10px] font-bold">
                        {{ user.name.substring(0, 2).toUpperCase() }}
                    </div>
                    <div class="leading-tight">
                        <p class="text-xs font-bold">{{ user.name }}</p>
                        <p class="text-[9px] text-green-500 font-bold uppercase tracking-widest">Online</p>
                    </div>
                </div>
                <Link :href="route('profile.edit')" class="p-2 hover:bg-gray-800 rounded-lg text-gray-500 hover:text-white transition">⚙</Link>
            </div>
        </aside>
    </div>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar { display: none; }
</style>
