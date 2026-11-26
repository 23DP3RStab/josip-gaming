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

const isLeaving = ref(false);
const showLeaveModal = ref(false);
const reportTarget = ref(null);
const messageListRef = ref(null);
const timeLeft = ref('...');

const hasVotedStay = computed(() =>
    props.votes.some((v) => v.user_id === props.auth.user.id && v.type === 'stay'),
);

const updateTimer = () => {
    if (props.conversation.is_expired) {
        timeLeft.value = t('chat.expired');
        return;
    }
    if (!props.conversation.expires_at) {
        timeLeft.value = t('chat.permanent');
        return;
    }
    const diff = new Date(props.conversation.expires_at).getTime() - Date.now();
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
        await axios.post(route('chat.read', props.conversation.id));
    } catch (error) {
        console.error('Failed to mark conversation as read', error);
    }
};

const confirmLeave = () => {
    isLeaving.value = true;
    showLeaveModal.value = false;
    tabStore.removeTab(props.conversation.id);
    router.post(route('chat.leave', props.conversation.id));
};

watch(
    () => props.messages.length,
    () => {
        markAsRead();
    },
);

onMounted(() => {
    updateTimer();
    markAsRead();
});

usePolling(() => {
    if (isLeaving.value) return;
    return new Promise((resolve) => {
        router.reload({
            only: ['messages', 'votes', 'conversation'],
            preserveScroll: true,
            onSuccess: () => updateTimer(),
            onFinish: () => resolve(),
        });
    });
}, 3000);
</script>

<template>
    <Head :title="conversation.game_name || t('chat.title')" />

    <AuthenticatedLayout>
        <div class="p-6 h-full flex flex-col">
            <ChatHeader
                :conversation="conversation"
                :time-left="timeLeft"
                :has-voted-stay="hasVotedStay"
                @request-leave="showLeaveModal = true"
            />

            <div class="bg-app-sidebar rounded-xl flex-1 flex flex-col border border-app-border overflow-hidden shadow-2xl min-h-0">
                <ParticipantBar
                    :users="conversation.users"
                    :current-user-id="auth.user.id"
                    @report-user="reportTarget = $event"
                />

                <MessageList
                    ref="messageListRef"
                    :messages="messages"
                    :current-user-id="auth.user.id"
                />

                <MessageComposer
                    :conversation-id="conversation.id"
                    :disabled="Boolean(conversation.is_expired)"
                    @sent="messageListRef?.scrollToBottom()"
                />
            </div>
        </div>

        <ConfirmModal
            :show="showLeaveModal"
            :title="t('chat.leave_confirm_title')"
            :message="t('chat.leave_confirm_message')"
            :confirm-label="t('chat.leave')"
            @close="showLeaveModal = false"
            @confirm="confirmLeave"
        />

        <ReportUserModal
            :show="Boolean(reportTarget)"
            :user="reportTarget"
            :conversation-id="conversation.id"
            @close="reportTarget = null"
        />
    </AuthenticatedLayout>
</template>
