<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref, nextTick, watch, computed } from 'vue';
import axios from 'axios';
import { useI18n } from 'vue-i18n';

const props = defineProps({
    conversation: Object,
    messages: Array,
    votes: Array,
    auth: Object
});

const { t } = useI18n();

const markAsRead = async () => {
    try {
        await axios.post(route('chat.read', props.conversation.id));
    } catch (e) {
        console.error("Failed to mark as read");
    }
};

const form = useForm({ message_text: '' });
const isLeaving = ref(false);
const isEditingName = ref(false);
const nameForm = useForm({ name: props.conversation.game_name });

const reportUser = (user) => {
    const reason = prompt(t('chat.report_prompt', { name: user.name }));
    if (reason) {
        router.post(route('report.store'), {
            reported_id: user.id,
            conversation_id: props.conversation.id,
            reason: reason
        });
    }
};

const saveName = () => {
    nameForm.patch(route('chat.update', props.conversation.id), { onSuccess: () => isEditingName.value = false });
};

const hasVotedStay = computed(() => {
    return props.votes.some(v => v.user_id === props.auth.user.id && v.type === 'stay');
});

const timeLeft = ref('...');
const updateTimer = () => {
    if (!props.conversation.expires_at) { timeLeft.value = 'Permanent'; return; }
    const diff = new Date(props.conversation.expires_at).getTime() - new Date().getTime();
    if (diff <= 0) { timeLeft.value = 'Expired'; return; }
    const h = Math.floor(diff / 3600000);
    const m = Math.floor((diff % 3600000) / 60000);
    timeLeft.value = `${h}h ${m}m remaining`;
};

const messageContainer = ref(null);
const scrollToBottom = () => {
    nextTick(() => { if (messageContainer.value) messageContainer.value.scrollTop = messageContainer.value.scrollHeight; });
};

watch(() => props.messages, () => {
    scrollToBottom();
    markAsRead();
}, { deep: true });

let pollingInterval = null;
onMounted(() => {
    scrollToBottom();
    updateTimer();
    markAsRead();

    pollingInterval = setInterval(() => {
        if (isLeaving.value) return;
        router.reload({
            only: ['messages', 'votes', 'conversation'],
            onSuccess: () => {
                updateTimer();
            }
        });
    }, 3000);
});

onUnmounted(() => clearInterval(pollingInterval));
</script>

<template>
    <Head title="Chat" />
    <AuthenticatedLayout>
        <div class="p-6 h-full flex flex-col">
            <div class="bg-app-sidebar p-4 mb-4 rounded-xl border border-app-border flex justify-between items-center shadow-lg transition-colors">
                <div class="flex items-center space-x-4">
                    <div v-if="!isEditingName" class="flex items-center group">
                        <h2 class="text-xl font-bold text-app-text">{{ conversation.game_name }}</h2>
                        <button @click="isEditingName = true" class="ml-2 text-gray-500 hover:text-app-text opacity-0 group-hover:opacity-100 transition">✎</button>
                    </div>
                    <form v-else @submit.prevent="saveName" class="flex items-center">
                        <input v-model="nameForm.name" class="bg-app-bg border-blue-500 rounded text-sm text-app-text px-2 py-1" />
                        <button type="submit" class="ml-2 text-green-500 text-sm font-bold">{{ t('common.save_caps') }}</button>
                    </form>
                    <span class="text-[10px] bg-yellow-500/10 text-yellow-500 px-2 py-1 rounded border border-yellow-500/20 uppercase font-mono">{{ timeLeft }}</span>
                </div>
                <div class="flex space-x-3">
                    <button v-if="conversation.type === 'lobby'" @click="router.post(route('chat.vote-stay', props.conversation.id))"
                            :disabled="hasVotedStay"
                            :class="['px-4 py-2 rounded-lg text-xs font-bold transition', hasVotedStay ? 'bg-app-bg text-gray-500' : 'bg-green-600 hover:bg-green-700 text-white']">
                        {{ hasVotedStay ? t('chat.voted_stay') : t('chat.vote_stay') }}
                    </button>
                    <button @click="router.post(route('chat.leave', props.conversation.id))" class="px-4 py-2 border border-red-500/50 text-red-500 rounded-lg text-xs font-bold hover:bg-red-600 hover:text-white transition">{{ t('chat.leave') }}</button>
                </div>
            </div>

            <div class="bg-app-sidebar rounded-xl flex-1 flex flex-col border border-app-border overflow-hidden shadow-2xl transition-colors">
                <div class="p-4 border-b border-app-border flex gap-2 overflow-x-auto no-scrollbar">
                    <span v-for="user in conversation.users" :key="user.id" class="text-[10px] px-3 py-1 bg-app-bg rounded-full border border-app-border text-gray-500 flex items-center transition-colors">
                        {{ user.name }} <span v-if="user.id === $page.props.auth.user.id" class="text-blue-500 font-black ml-1">●</span>
                        <button v-if="user.id !== auth.user.id" @click="reportUser(user)" class="ml-2 text-red-900/50 hover:text-red-500 font-bold transition">!</button>
                    </span>
                </div>

                <div ref="messageContainer" class="flex-1 overflow-y-auto space-y-4 p-6 custom-scrollbar">
                    <div v-for="message in messages" :key="message.id" :class="['flex flex-col', message.user_id === $page.props.auth.user.id ? 'items-end' : 'items-start']">
                        <div :class="['max-w-[70%] px-4 py-2 rounded-2xl shadow-sm transition-colors',
                                     message.user_id === $page.props.auth.user.id ? 'bg-blue-600 text-white rounded-tr-none' : 'bg-app-bg text-app-text rounded-tl-none border border-app-border']">
                            <p class="text-[9px] font-black uppercase text-gray-500 mb-1" v-if="message.user_id !== $page.props.auth.user.id">{{ message.user.name }}</p>
                            <p class="text-sm leading-relaxed">{{ message.message_text }}</p>
                        </div>
                        <span class="text-[9px] text-gray-500 mt-1 uppercase font-bold tracking-tighter">{{ new Date(message.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }}</span>
                    </div>
                </div>

                <form @submit.prevent="form.post(route('chat.messages.store', props.conversation.id), { onSuccess: () => { form.reset(); scrollToBottom(); } })" class="p-4 bg-app-bg/50 border-t border-app-border flex gap-2 transition-colors">
                    <input v-model="form.message_text" placeholder="Message match..." class="flex-1 bg-app-bg border-none rounded-xl text-sm text-app-text placeholder-gray-500 transition-colors" />
                    <button type="submit" class="bg-blue-600 px-6 py-2 rounded-xl font-bold text-white hover:bg-blue-700 transition">{{ t('common.send_caps') }}</button>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
