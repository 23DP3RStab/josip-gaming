<script setup>
import { nextTick, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    messages: { type: Array, default: () => [] },
    currentUserId: { type: Number, required: true },
    allowReport: { type: Boolean, default: true },
});

const emit = defineEmits(['report-message']);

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
    <div ref="container" class="flex-1 overflow-y-auto space-y-4 p-5 custom-scrollbar">
        <p v-if="messages.length === 0" class="text-center text-sm text-app-muted italic py-10">
            {{ t('chat.empty_messages') }}
        </p>

        <template v-for="message in messages" :key="message.id">
            <div v-if="message.is_system" class="flex justify-center">
                <div class="max-w-xl w-full px-4 py-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-center">
                    <p class="text-xs font-medium text-app-text whitespace-pre-line leading-relaxed">
                        {{ message.message_text }}
                    </p>
                    <span class="text-[10px] text-app-muted mt-1 block font-mono">
                        {{ new Date(message.created_at).toLocaleString([], { dateStyle: 'short', timeStyle: 'short' }) }}
                    </span>
                </div>
            </div>

            <div
                v-else
                :class="['flex flex-col group', message.user_id === currentUserId ? 'items-end' : 'items-start']"
            >
                <div class="flex items-end gap-1.5 max-w-[75%]">
                    <div
                        :class="[
                            'px-4 py-2.5 rounded-2xl shadow-sm',
                            message.user_id === currentUserId
                                ? 'bg-blue-600 rounded-tr-sm text-white'
                                : 'bg-app-bg rounded-tl-sm text-app-text border border-app-border',
                        ]"
                    >
                        <div
                            v-if="message.user_id !== currentUserId"
                            class="flex items-center gap-1.5 mb-1"
                        >
                            <p class="text-[10px] font-bold text-app-muted">
                                {{ message.user?.name }}
                            </p>
                            <span
                                v-if="message.user?.role === 'admin'"
                                class="text-[9px] font-black uppercase px-1.5 py-0.5 rounded bg-blue-500/15 text-blue-400"
                            >
                                ADMIN
                            </span>
                        </div>
                        <p class="text-sm leading-relaxed break-words whitespace-pre-line">
                            {{ message.message_text }}
                        </p>
                    </div>

                    <button
                        v-if="allowReport && message.user_id !== currentUserId && message.user"
                        type="button"
                        class="inline-flex items-center justify-center w-6 h-6 shrink-0 rounded-lg opacity-0 group-hover:opacity-100 focus:opacity-100 text-app-muted hover:text-red-500 hover:bg-red-500/15 transition"
                        :title="t('chat.report_message')"
                        @click="emit('report-message', message)"
                    >
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z" />
                            <line x1="4" y1="22" x2="4" y2="15" />
                        </svg>
                    </button>
                </div>

                <span class="text-[10px] text-app-muted mt-1 font-mono px-1">
                    {{ new Date(message.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }}
                </span>
            </div>
        </template>
    </div>
</template>
