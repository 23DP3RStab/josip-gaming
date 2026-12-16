<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import { useI18n } from 'vue-i18n';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ChatHeader from '@/Components/Chat/ChatHeader.vue';
import ParticipantBar from '@/Components/Chat/ParticipantBar.vue';
import MessageList from '@/Components/Chat/MessageList.vue';
import MessageComposer from '@/Components/Chat/MessageComposer.vue';
import ConfirmModal from '@/Components/Modals/ConfirmModal.vue';
import ReportUserModal from '@/Components/Modals/ReportUserModal.vue';
import FeedbackModal from '@/Components/Modals/FeedbackModal.vue';
import SquadFeedbackPromptModal from '@/Components/Modals/SquadFeedbackPromptModal.vue';
import { usePolling } from '@/Composables/usePolling';
import { useTabStore } from '@/Stores/tabStore';

const { t } = useI18n();
const tabStore = useTabStore();

const props = defineProps({
    conversation: { type: Object, required: true },
    messages: { type: Array, default: () => [] },
    votes: { type: Array, default: () => [] },
    auth: { type: Object, required: true },
});

const liveConversation = ref(props.conversation);
const liveMessages = ref([...props.messages]);
const liveVotes = ref([...props.votes]);

const isLeaving = ref(false);
const showLeaveModal = ref(false);
const showLeaveFeedbackModal = ref(false);
const reportTarget = ref(null);
const reportMessage = ref(null);
const blockTarget = ref(null);
const feedbackTarget = ref(null);
const messageListRef = ref(null);
const timeLeft = ref('...');

const confirmBlockUser = () => {
    if (!blockTarget.value) return;
    const targetId = blockTarget.value.id;
    blockTarget.value = null;
    router.post(route('blocks.store', targetId), {}, { preserveScroll: true });
};

const unblockUser = (user) => {
    router.delete(route('blocks.destroy', user.id), { preserveScroll: true });
};

const openUserReport = (user) => {
    reportTarget.value = user;
    reportMessage.value = null;
};

const openMessageReport = (message) => {
    reportTarget.value = message.user;
    reportMessage.value = message;
};

const closeReportModal = () => {
    reportTarget.value = null;
    reportMessage.value = null;
};

const lastMessageId = computed(() => {
    const list = liveMessages.value;
    return list.length > 0 ? list[list.length - 1].id : 0;
});

const hasVotedStay = computed(() =>
    liveVotes.value.some((v) => v.user_id === props.auth.user.id && v.type === 'stay'),
);

const isReportChat = computed(() => liveConversation.value.type === 'report');
const allowFeedback = computed(() => ['lobby', 'group'].includes(liveConversation.value.type));

const eligibleLeaveTeammates = computed(() => {
    if (!allowFeedback.value) return [];
    return (liveConversation.value.users || [])
        .filter(
            (u) =>
                u.id !== props.auth.user.id &&
                !u.my_feedback &&
                !u.feedback_cooldown_until,
        )
        .map((u) => ({
            id: u.id,
            name: u.name,
            reputation_score: u.reputation_score ?? 50,
            reputation_tier: u.reputation_tier,
        }));
});

const leaveFeedbackPrompt = computed(() => {
    if (!showLeaveFeedbackModal.value || eligibleLeaveTeammates.value.length === 0) {
        return null;
    }
    return {
        conversation_id: liveConversation.value.id,
        game_name: liveConversation.value.game_name,
        type: liveConversation.value.type,
        is_expired: Boolean(liveConversation.value.is_expired),
        created_at: liveConversation.value.created_at,
        teammates: eligibleLeaveTeammates.value,
    };
});

const handleRequestLeave = () => {
    const minMinutes = liveConversation.value.feedback_leave_min_minutes ?? 15;
    const createdAtMs = liveConversation.value.created_at
        ? new Date(liveConversation.value.created_at).getTime()
        : null;
    const elapsedMinutes = createdAtMs !== null ? (Date.now() - createdAtMs) / 60000 : 0;

    if (
        allowFeedback.value &&
        !liveConversation.value.feedback_prompt_dismissed &&
        elapsedMinutes >= minMinutes &&
        eligibleLeaveTeammates.value.length > 0
    ) {
        showLeaveFeedbackModal.value = true;
        return;
    }

    showLeaveModal.value = true;
};

const handleSubmittedAndLeft = () => {
    isLeaving.value = true;
    showLeaveFeedbackModal.value = false;
    tabStore.removeTab(liveConversation.value.id);
};

const updateTimer = () => {
    if (liveConversation.value.is_expired) {
        timeLeft.value = t('chat.expired');
        return;
    }
    if (!liveConversation.value.expires_at) {
        timeLeft.value = t('chat.permanent');
        return;
    }
    const diff = new Date(liveConversation.value.expires_at).getTime() - Date.now();
    if (diff <= 0) {
        timeLeft.value = t('chat.expired');
        return;
    }
    const hours = Math.floor(diff / 3600000);
    const minutes = Math.floor((diff % 3600000) / 60000);
    timeLeft.value = t('chat.time_remaining', { hours, minutes });
};

const markAsRead = async () => {
    try {
        await axios.post(route('chat.read', liveConversation.value.id));
        tabStore.clearUnread(liveConversation.value.id);
    } catch (error) {
        console.error('Failed to mark conversation as read', error);
    }
};

const appendUniqueMessages = (incoming) => {
    if (!incoming?.length) return false;
    const seen = new Set(liveMessages.value.map((m) => m.id));
    let added = false;
    for (const msg of incoming) {
        if (!seen.has(msg.id)) {
            liveMessages.value.push(msg);
            seen.add(msg.id);
            added = true;
        }
    }
    return added;
};

watch(
    () => props.conversation,
    (conv, prev) => {
        liveConversation.value = conv;
        if (!prev || conv.id !== prev.id) {
            liveMessages.value = [...props.messages];
            liveVotes.value = [...props.votes];
            updateTimer();
            markAsRead();
        }
    },
);

watch(
    () => props.messages,
    (msgs) => {
        if (props.conversation.id === liveConversation.value.id) {
            liveMessages.value = [...msgs];
        }
    },
);

watch(
    () => props.votes,
    (votes) => {
        if (props.conversation.id === liveConversation.value.id) {
            liveVotes.value = [...votes];
        }
    },
);

const confirmLeave = () => {
    isLeaving.value = true;
    showLeaveModal.value = false;
    showLeaveFeedbackModal.value = false;
    tabStore.removeTab(liveConversation.value.id);
    router.post(route('chat.leave', liveConversation.value.id));
};

onMounted(() => {
    updateTimer();
    markAsRead();
});

// Lightweight incremental polling every 1 second
usePolling(async () => {
    if (isLeaving.value) return;
    try {
        const { data } = await axios.get(route('chat.poll', liveConversation.value.id), {
            params: { after_id: lastMessageId.value },
        });
        const added = appendUniqueMessages(data.messages);
        if (data.conversation) {
            liveConversation.value = data.conversation;
            tabStore.updateTabName(
                data.conversation.id,
                data.conversation.game_name || t('chat.private_chat'),
            );
        }
        if (Array.isArray(data.votes)) {
            liveVotes.value = data.votes;
        }
        updateTimer();
        if (added) {
            markAsRead();
        }
    } catch (error) {
        const status = error?.response?.status;
        if (status === 403 || status === 404) {
            isLeaving.value = true;
            const nextTab = tabStore.removeTab(liveConversation.value.id);
            router.visit(nextTab ? route('chat.show', nextTab.id) : route('dashboard'));
            return;
        }
        console.error('Chat poll failed', error);
    }
}, 1000);
</script>

<template>
    <Head :title="liveConversation.game_name || t('chat.title')" />

    <AuthenticatedLayout
        :suppress-feedback-prompt="showLeaveFeedbackModal || Boolean(feedbackTarget)"
    >
        <div class="p-4 h-full flex flex-col gap-3">
            <ChatHeader
                :conversation="liveConversation"
                :time-left="timeLeft"
                :has-voted-stay="hasVotedStay"
                @request-leave="handleRequestLeave"
            />

            <div class="bg-app-surface rounded-2xl flex-1 flex flex-col border border-app-border overflow-hidden shadow-sm min-h-0">
                <ParticipantBar
                    :users="liveConversation.users"
                    :current-user-id="auth.user.id"
                    :allow-report="!isReportChat"
                    :allow-block="!isReportChat"
                    :allow-feedback="allowFeedback"
                    @report-user="openUserReport"
                    @block-user="blockTarget = $event"
                    @unblock-user="unblockUser"
                    @rate-user="feedbackTarget = $event"
                />

                <MessageList
                    ref="messageListRef"
                    :messages="liveMessages"
                    :current-user-id="auth.user.id"
                    :allow-report="!isReportChat"
                    @report-message="openMessageReport"
                />

                <MessageComposer
                    :conversation-id="liveConversation.id"
                    :conversation-type="liveConversation.type"
                    :is-expired="Boolean(liveConversation.is_expired)"
                    :is-closed="Boolean(liveConversation.is_closed)"
                    :is-blocked-private="Boolean(liveConversation.is_blocked_private)"
                    :blocked-by-me="Boolean(liveConversation.blocked_by_me)"
                    :other-user-id="liveConversation.other_user_id"
                    :mute="auth.mute"
                    @sent="messageListRef?.scrollToBottom()"
                />
            </div>
        </div>

        <ConfirmModal
            :show="showLeaveModal"
            :title="isReportChat ? t('chat.dismiss_confirm_title') : t('chat.leave_confirm_title')"
            :message="isReportChat ? t('chat.dismiss_confirm_message') : t('chat.leave_confirm_message')"
            :confirm-label="isReportChat ? t('chat.dismiss_ticket') : t('chat.leave')"
            @close="showLeaveModal = false"
            @confirm="confirmLeave"
        />

        <ConfirmModal
            :show="Boolean(blockTarget)"
            :title="t('blocks.confirm_title', { name: blockTarget?.name || '' })"
            :message="t('blocks.confirm_message')"
            :confirm-label="t('blocks.block_user')"
            @close="blockTarget = null"
            @confirm="confirmBlockUser"
        />

        <ReportUserModal
            :show="Boolean(reportTarget)"
            :user="reportTarget"
            :conversation-id="liveConversation.id"
            :reported-message="reportMessage"
            @close="closeReportModal"
        />

        <FeedbackModal
            :show="Boolean(feedbackTarget)"
            :user="feedbackTarget"
            :conversation-id="liveConversation.id"
            @close="feedbackTarget = null"
        />

        <SquadFeedbackPromptModal
            :show="showLeaveFeedbackModal"
            :prompt="leaveFeedbackPrompt"
            mode="leave"
            @close="showLeaveFeedbackModal = false"
            @skip-and-leave="confirmLeave"
            @submitted-and-left="handleSubmittedAndLeft"
        />
    </AuthenticatedLayout>
</template>
