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
    <div ref="container" class="flex-1 overflow-y-auto space-y-4 p-6 custom-scrollbar">
        <p v-if="messages.length === 0" class="text-center text-sm text-app-muted italic py-8">
            {{ t('chat.empty_messages') }}
        </p>

        <template v-for="message in messages" :key="message.id">
            <div v-if="message.is_system" class="flex justify-center">
                <div class="max-w-xl w-full px-4 py-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-center">
                    <p class="text-xs font-medium text-app-text whitespace-pre-line leading-relaxed">
                        {{ message.message_text }}
                    </p>
                    <span class="text-[9px] text-app-muted mt-1 block uppercase font-bold">
                        {{ new Date(message.created_at).toLocaleString([], { dateStyle: 'short', timeStyle: 'short' }) }}
                    </span>
                </div>
            </div>

            <div
                v-else
                :class="['flex flex-col group', message.user_id === currentUserId ? 'items-end' : 'items-start']"
            >
                <div class="flex items-end gap-2 max-w-[75%]">
                    <div
                        :class="[
                            'px-4 py-2 rounded-2xl shadow-sm',
                            message.user_id === currentUserId
                                ? 'bg-blue-600 rounded-tr-none text-white'
                                : 'bg-app-bg rounded-tl-none text-app-text border border-app-border',
                        ]"
                    >
                        <div
                            v-if="message.user_id !== currentUserId"
                            class="flex items-center gap-1.5 mb-1"
                        >
                            <p class="text-[9px] font-black uppercase opacity-70">
                                {{ message.user?.name }}
                            </p>
                            <span
                                v-if="message.user?.role === 'admin'"
                                class="text-[8px] font-black uppercase px-1 py-0.5 rounded bg-blue-500/20 text-blue-400"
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
                        class="opacity-0 group-hover:opacity-100 focus:opacity-100 px-1.5 py-1 rounded-md text-[10px] font-black uppercase text-red-500/70 hover:text-red-500 hover:bg-red-500/10 transition"
                        :title="t('chat.report_message')"
                        @click="emit('report-message', message)"
                    >
                        ⚑
                    </button>
                </div>

                <span class="text-[9px] text-app-muted mt-1 uppercase font-bold">
                    {{ new Date(message.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }}
                </span>
            </div>
        </template>
    </div>
</template>
