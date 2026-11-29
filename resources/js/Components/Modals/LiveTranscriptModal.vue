<script setup>
import { ref, watch } from 'vue';
import axios from 'axios';
import { useI18n } from 'vue-i18n';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const { t } = useI18n();

const props = defineProps({
    show: { type: Boolean, default: false },
    reportId: { type: Number, default: null },
});

const emit = defineEmits(['close']);

const loading = ref(false);
const error = ref('');
const transcript = ref(null);

watch(
    () => [props.show, props.reportId],
    async ([open, id]) => {
        if (!open || !id) return;
        loading.value = true;
        error.value = '';
        transcript.value = null;

        try {
            const { data } = await axios.get(route('admin.reports.transcript', id));
            transcript.value = data;
        } catch {
            error.value = t('admin.evidence.load_failed');
        } finally {
            loading.value = false;
        }
    },
);
</script>

<template>
    <Modal :show="show" max-width="2xl" @close="emit('close')">
        <div class="bg-app-surface p-6 text-app-text space-y-4">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-black uppercase tracking-tight">
                        {{ t('admin.evidence.live_transcript_title', { id: reportId || '' }) }}
                    </h2>
                    <p v-if="transcript?.conversation" class="text-xs text-app-muted mt-0.5">
                        {{ transcript.conversation.game_name || transcript.conversation.type }}
                        · {{ transcript.conversation.participants?.join(', ') }}
                    </p>
                </div>
                <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded bg-blue-500/15 text-blue-400">
                    {{ t('admin.evidence.read_only') }}
                </span>
            </div>

            <p v-if="loading" class="text-sm text-app-muted py-8 text-center">
                {{ t('admin.evidence.loading') }}
            </p>

            <p v-else-if="error" class="text-sm text-red-500 py-6 text-center">
                {{ error }}
            </p>

            <p v-else-if="transcript && !transcript.available" class="text-sm text-app-muted italic py-6 text-center">
                {{ t('admin.evidence.chat_deleted') }}
            </p>

            <div
                v-else-if="transcript"
                class="space-y-2 max-h-[60vh] overflow-y-auto custom-scrollbar pr-1 bg-app-bg p-4 rounded-xl border border-app-border"
            >
                <p v-if="!transcript.messages?.length" class="text-xs text-app-muted italic text-center py-4">
                    {{ t('admin.evidence.no_messages') }}
                </p>

                <div
                    v-for="msg in transcript.messages"
                    :key="msg.id"
                    :class="[
                        'px-3 py-2 rounded-lg text-xs border',
                        msg.is_reported
                            ? 'bg-red-500/15 border-red-500/60 ring-1 ring-red-500/40'
                            : 'bg-app-surface border-app-border/60',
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

            <div class="flex justify-end pt-2 border-t border-app-border">
                <SecondaryButton type="button" @click="emit('close')">
                    {{ t('common.close') }}
                </SecondaryButton>
            </div>
        </div>
    </Modal>
</template>
