<script setup>
import { computed, onMounted, watch } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import { useQueueStore } from '@/Stores/queueStore';
import { useTabStore } from '@/Stores/tabStore';
import { usePolling } from '@/Composables/usePolling';
import MatchmakingSidebar from '@/Components/Sidebar/MatchmakingSidebar.vue';
import ChatTabBar from '@/Components/Sidebar/ChatTabBar.vue';
import SocialSidebar from '@/Components/Sidebar/SocialSidebar.vue';
import FlashToast from '@/Components/FlashToast.vue';
import WarningNoticeModal from '@/Components/Modals/WarningNoticeModal.vue';

const page = usePage();
const queueStore = useQueueStore();
const tabStore = useTabStore();

const user = computed(() => page.props.auth.user);
const gameAccounts = computed(() => page.props.auth.gameAccounts || []);
const conversations = computed(() => page.props.auth.conversations || []);
const reportChats = computed(() => page.props.auth.reportChats || []);
const activeLobby = computed(() => page.props.auth.activeLobby || null);
const activeQueue = computed(() => page.props.auth.activeQueue || null);
const friends = computed(() => page.props.auth.friends || []);
const pendingRequests = computed(() => page.props.auth.pendingRequests || []);

const syncCurrentTab = () => {
    const currentConv = page.props.conversation;
    if (currentConv) {
        tabStore.addTab(currentConv);
    }
};

watch(
    activeQueue,
    (queue) => {
        queueStore.syncFromServer(queue);
    },
    { immediate: true },
);

watch(() => page.url, syncCurrentTab);
onMounted(syncCurrentTab);

usePolling(() => {
    return new Promise((resolve) => {
        router.reload({
            only: ['auth'],
            preserveScroll: true,
            preserveState: true,
            onFinish: () => resolve(),
        });
    });
}, 3000);
</script>

<template>
    <div class="flex h-screen bg-app-bg text-app-text overflow-hidden font-sans transition-colors duration-300">
        <MatchmakingSidebar
            :user="user"
            :game-accounts="gameAccounts"
            :active-lobby="activeLobby"
            :active-queue="activeQueue"
        />

        <main class="flex-1 flex flex-col bg-app-bg min-w-0 relative">
            <ChatTabBar />
            <div class="flex-1 overflow-y-auto custom-scrollbar">
                <slot />
            </div>
        </main>

        <SocialSidebar
            :user="user"
            :active-lobby="activeLobby"
            :conversations="conversations"
            :report-chats="reportChats"
            :friends="friends"
            :pending-requests="pendingRequests"
        />

        <WarningNoticeModal />
        <FlashToast />
    </div>
</template>
