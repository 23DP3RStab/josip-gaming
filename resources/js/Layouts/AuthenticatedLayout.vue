<script setup>
import { computed, watch } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import { useQueueStore } from '@/Stores/queueStore';
import { useTabStore } from '@/Stores/tabStore';
import { usePolling } from '@/Composables/usePolling';
import MatchmakingSidebar from '@/Components/Sidebar/MatchmakingSidebar.vue';
import ChatTabBar from '@/Components/Sidebar/ChatTabBar.vue';
import SocialSidebar from '@/Components/Sidebar/SocialSidebar.vue';
import FlashToast from '@/Components/FlashToast.vue';
import WarningNoticeModal from '@/Components/Modals/WarningNoticeModal.vue';
import SquadFeedbackPromptModal from '@/Components/Modals/SquadFeedbackPromptModal.vue';

const props = defineProps({
    suppressFeedbackPrompt: { type: Boolean, default: false },
});

const page = usePage();
const queueStore = useQueueStore();
const tabStore = useTabStore();

const user = computed(() => page.props.auth.user);
const gameAccounts = computed(() => page.props.auth.gameAccounts || []);
const conversations = computed(() => page.props.auth.conversations || []);
const reportChats = computed(() => page.props.auth.reportChats || []);
const reportChatsTotal = computed(() => page.props.auth.reportChatsTotal ?? reportChats.value.length);
const activeLobby = computed(() => page.props.auth.activeLobby || null);
const activeQueue = computed(() => page.props.auth.activeQueue || null);
const friends = computed(() => page.props.auth.friends || []);
const pendingRequests = computed(() => page.props.auth.pendingRequests || []);
const activeSessionsCount = computed(() => page.props.auth.activeSessionsCount || 1);
const currentConversation = computed(() => page.props.conversation || null);
const hasBlockingWarning = computed(
    () => (page.props.auth?.unacknowledgedWarnings || []).length > 0,
);
const isDnd = computed(() => user.value?.status === 'dnd');
const pendingFeedbackPrompt = computed(() => page.props.auth?.pendingFeedbackPrompt || null);
const showAutoFeedbackPrompt = computed(
    () =>
        Boolean(pendingFeedbackPrompt.value) &&
        !hasBlockingWarning.value &&
        !isDnd.value &&
        !props.suppressFeedbackPrompt,
);

// Keep tab store scoped to the active account (resets immediately on account switch/logout)
watch(
    () => user.value?.id ?? null,
    (userId) => {
        tabStore.initForUser(userId);
        queueStore.resetForUser(userId);
    },
    { immediate: true },
);

// Sync queue state and catch match-found transitions reliably
watch(
    [() => user.value?.id ?? null, activeQueue, activeLobby],
    ([userId, queue, lobby]) => {
        queueStore.syncFromServer(userId, queue, lobby);
    },
    { immediate: true },
);

// Ensure current conversation tab is open and stale/deleted tabs are pruned
watch(
    [conversations, reportChats, currentConversation],
    ([convs, reports, current]) => {
        if (!user.value?.id) return;
        tabStore.initForUser(user.value.id);
        if (current) {
            tabStore.addTab(current);
            tabStore.clearUnread(current.id);
        }
        tabStore.reconcileWithServer(convs, reports, current);
    },
    { immediate: true },
);

usePolling(() => {
    if (!user.value?.id) return;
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
            :report-chats-total="reportChatsTotal"
            :friends="friends"
            :pending-requests="pendingRequests"
            :active-sessions-count="activeSessionsCount"
        />

        <WarningNoticeModal />
        <SquadFeedbackPromptModal
            :show="showAutoFeedbackPrompt"
            :prompt="pendingFeedbackPrompt"
            mode="auto"
        />
        <FlashToast />
    </div>
</template>
