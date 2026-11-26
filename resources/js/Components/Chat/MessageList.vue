<script setup>
import { nextTick, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    messages: { type: Array, default: () => [] },
    currentUserId: { type: Number, required: true },
});

const container = ref(null);

const scrollToBottom = () => {
    nextTick(() => {
        if (container.value) {
            container.value.scrollTop = container.value.scrollHeight;
        }
    });
};

watch(() => props.messages.length, scrollToBottom);
onMounted(scrollToBottom);

defineExpose({ scrollToBottom });
</script>

<template>
    <div ref="container" class="flex-1 overflow-y-auto space-y-4 p-6 custom-scrollbar">
        <p v-if="messages.length === 0" class="text-center text-sm text-app-muted italic py-8">
            {{ t('chat.empty_messages') }}
        </p>

        <div
            v-for="message in messages"
            :key="message.id"
            :class="['flex flex-col', message.user_id === currentUserId ? 'items-end' : 'items-start']"
        >
            <div
                :class="[
                    'max-w-[70%] px-4 py-2 rounded-2xl shadow-sm',
                    message.user_id === currentUserId
                        ? 'bg-blue-600 rounded-tr-none text-white'
                        : 'bg-app-bg rounded-tl-none text-app-text border border-app-border',
                ]"
            >
                <p
                    v-if="message.user_id !== currentUserId"
                    class="text-[9px] font-black uppercase opacity-60 mb-1"
                >
                    {{ message.user?.name }}
                </p>
                <p class="text-sm leading-relaxed break-words">{{ message.message_text }}</p>
            </div>
            <span class="text-[9px] text-app-muted mt-1 uppercase font-bold">
                {{ new Date(message.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }}
            </span>
        </div>
    </div>
</template>
