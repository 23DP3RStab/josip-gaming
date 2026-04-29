<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref, nextTick, watch, computed } from 'vue';

const props = defineProps({
    conversation: Object,
    messages: Array,
    votes: Array,
    auth: Object
});

const form = useForm({ message_text: '' });
const isLeaving = ref(false);

const isEditingName = ref(false);
const nameForm = useForm({ name: props.conversation.game_name });

const saveName = () => {
    nameForm.patch(route('chat.update', props.conversation.id), {
        onSuccess: () => isEditingName.value = false
    });
};

const hasVotedStay = computed(() => {
    return props.votes.some(v => v.user_id === props.auth.user.id && v.type === 'stay');
});

const timeLeft = ref('Calculating...');
const updateTimer = () => {
    if (!props.conversation.expires_at) { timeLeft.value = 'Permanent Group'; return; }
    const diff = new Date(props.conversation.expires_at).getTime() - new Date().getTime();
    if (diff <= 0) { timeLeft.value = 'Expired'; return; }
    const h = Math.floor(diff / 3600000);
    const m = Math.floor((diff % 3600000) / 60000);
    timeLeft.value = `${h}h ${m}m remaining`;
};

const leaveChat = () => {
    if (confirm('Are you sure?')) {
        isLeaving.value = true;
        router.post(route('chat.leave', props.conversation.id));
    }
};

const sendMessage = () => {
    if (!form.message_text.trim()) return;
    form.post(route('chat.messages.store', props.conversation.id), {
        onSuccess: () => { form.reset(); scrollToBottom(); },
    });
};

const messageContainer = ref(null);
const scrollToBottom = () => {
    nextTick(() => { if (messageContainer.value) messageContainer.value.scrollTop = messageContainer.value.scrollHeight; });
};

let pollingInterval = null;
onMounted(() => {
    scrollToBottom();
    updateTimer();
    pollingInterval = setInterval(() => {
        if (isLeaving.value) return;
        router.reload({ only: ['messages', 'votes', 'conversation'], onSuccess: () => { scrollToBottom(); updateTimer(); } });
    }, 3000);
});

onUnmounted(() => clearInterval(pollingInterval));
</script>

<template>
    <Head title="Chat" />
    <AuthenticatedLayout>
        <div class="p-6 h-full flex flex-col">
            <div class="bg-gray-800 p-4 mb-4 rounded-xl border border-gray-700 flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    <div v-if="!isEditingName" class="flex items-center group">
                        <h2 class="text-xl font-bold text-white">{{ conversation.game_name }}</h2>
                        <button @click="isEditingName = true" class="ml-2 text-gray-500 hover:text-white opacity-0 group-hover:opacity-100 transition">✎</button>
                    </div>
                    <form v-else @submit.prevent="saveName" class="flex items-center">
                        <input v-model="nameForm.name" class="bg-gray-900 border-blue-500 rounded text-sm text-white px-2 py-1" />
                        <button type="submit" class="ml-2 text-green-500 text-sm font-bold">SAVE</button>
                    </form>
                    <p class="text-[10px] text-yellow-500 font-mono tracking-widest border border-yellow-500/30 px-2 py-1 rounded">{{ timeLeft.toUpperCase() }}</p>
                </div>
                <div class="flex space-x-3">
                    <button v-if="conversation.type === 'lobby'" @click="router.post(route('chat.vote-stay', props.conversation.id))"
                            :disabled="hasVotedStay" :class="['px-4 py-2 rounded-lg text-xs font-bold', hasVotedStay ? 'bg-gray-700 text-gray-500' : 'bg-green-600 hover:bg-green-700 text-white']">
                        {{ hasVotedStay ? 'VOTED STAY' : 'STAY AS GROUP' }}
                    </button>
                    <button @click="leaveChat" class="px-4 py-2 bg-red-600/20 text-red-500 border border-red-600/50 rounded-lg text-xs font-bold hover:bg-red-600 hover:text-white transition">LEAVE</button>
                </div>
            </div>

            <div class="bg-gray-800 rounded-xl flex-1 flex flex-col border border-gray-700 overflow-hidden shadow-2xl">
                <div class="p-4 border-b border-gray-700 flex gap-2">
                    <span v-for="user in conversation.users" :key="user.id" class="text-[10px] px-2 py-1 bg-gray-900 rounded-full border border-gray-700 text-gray-400">
                        {{ user.name }} <span v-if="user.id === $page.props.auth.user.id" class="text-blue-500 font-black">●</span>
                    </span>
                </div>
                <div ref="messageContainer" class="flex-1 overflow-y-auto space-y-4 p-6 custom-scrollbar">
                    <div v-for="message in messages" :key="message.id" :class="['flex flex-col', message.user_id === $page.props.auth.user.id ? 'items-end' : 'items-start']">
                        <div :class="['max-w-[70%] px-4 py-2 rounded-2xl shadow-sm', message.user_id === $page.props.auth.user.id ? 'bg-blue-600 rounded-tr-none' : 'bg-gray-700 rounded-tl-none']">
                            <p class="text-[9px] font-black uppercase tracking-tighter text-gray-300 mb-1" v-if="message.user_id !== $page.props.auth.user.id">{{ message.user.name }}</p>
                            <p class="text-sm leading-relaxed">{{ message.message_text }}</p>
                        </div>
                        <span class="text-[9px] text-gray-600 mt-1 uppercase font-bold">{{ new Date(message.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }}</span>
                    </div>
                </div>
                <form @submit.prevent="sendMessage" class="p-4 bg-gray-900 flex gap-2">
                    <input v-model="form.message_text" type="text" placeholder="Message match..." class="flex-1 bg-gray-800 border-none rounded-xl text-sm placeholder-gray-600" />
                    <button type="submit" class="bg-blue-600 px-6 py-2 rounded-xl font-bold hover:bg-blue-700">SEND</button>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #374151; border-radius: 10px; }
</style>
