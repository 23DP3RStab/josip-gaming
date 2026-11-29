<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    evidence: { type: Object, default: null },
    reportId: { type: Number, required: true },
    hasLiveConversation: { type: Boolean, default: false },
});

const emit = defineEmits(['open-live-transcript']);

const messages = computed(() => props.evidence?.messages || []);
</script>

<template>
    <div class="rounded-xl border border-app-border bg-app-bg p-3.5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="text-[10px] font-black uppercase tracking-widest text-app-muted">
                    {{ t('admin.evidence.title') }}
                </span>
                <span
                    v-if="evidence?.conversation_name"
                    class="text-[10px] font-bold px-2 py-0.5 rounded bg-app-surface text-app-muted border border-app-border"
                >
                    {{ evidence.conversation_name }} ({{ evidence.conversation_type }})
                </span>
            </div>

            <button
                v-if="hasLiveConversation"
                type="button"
                class="text-[10px] font-black uppercase text-blue-500 hover:text-blue-400 underline"
                @click="emit('open-live-transcript', reportId)"
            >
                {{ t('admin.evidence.view_full_chat') }}
            </button>
            <span
                v-else-if="evidence"
                class="text-[10px] italic text-app-muted"
            >
                {{ t('admin.evidence.archived_snapshot') }}
            </span>
        </div>

        <p v-if="messages.length === 0" class="text-xs italic text-app-muted">
            {{ t('admin.evidence.no_messages') }}
        </p>

        <div v-else class="space-y-1.5 max-h-60 overflow-y-auto custom-scrollbar pr-1">
            <div
                v-for="msg in messages"
                :key="msg.id"
                :class="[
                    'px-3 py-2 rounded-lg text-xs border',
                    msg.is_reported
                        ? 'bg-red-500/15 border-red-500/50 text-app-text'
                        : 'bg-app-surface/70 border-app-border/60 text-app-text',
                ]"
            >
                <div class="flex items-center justify-between gap-2 mb-0.5">
                    <div class="flex items-center gap-1.5">
                        <span class="font-bold text-[11px]" :class="msg.is_reported ? 'text-red-400' : 'text-app-text'">
                            {{ msg.user_name }}
                        </span>
                        <span
                            v-if="msg.is_reported"
                            class="text-[9px] font-black uppercase px-1.5 py-0.5 rounded bg-red-600 text-white"
                        >
                            {{ t('admin.evidence.reported_badge') }}
                        </span>
                    </div>
                    <span class="text-[10px] text-app-muted">
                        {{ new Date(msg.created_at).toLocaleString([], { dateStyle: 'short', timeStyle: 'short' }) }}
                    </span>
                </div>
                <p class="whitespace-pre-line break-words leading-relaxed">{{ msg.message_text }}</p>
            </div>
        </div>
    </div>
</template>
