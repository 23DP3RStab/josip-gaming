<script setup>
import { computed, ref, watch } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useTabStore } from '@/Stores/tabStore';

const { t } = useI18n();
const tabStore = useTabStore();

const props = defineProps({
    conversation: { type: Object, required: true },
    timeLeft: { type: String, required: true },
    hasVotedStay: { type: Boolean, default: false },
});

const emit = defineEmits(['request-leave']);

const isEditingName = ref(false);
const nameForm = useForm({ name: props.conversation.game_name || '' });

watch(
    () => props.conversation.game_name,
    (val) => {
        if (!isEditingName.value) {
            nameForm.name = val || '';
        }
    },
);

const canRename = computed(
    () => props.conversation.type !== 'private' && !props.conversation.is_expired,
);

const saveName = () => {
    nameForm.patch(route('chat.update', props.conversation.id), {
        preserveScroll: true,
        onSuccess: () => {
            isEditingName.value = false;
            tabStore.updateTabName(props.conversation.id, nameForm.name);
        },
    });
};

const voteStay = () => {
    router.post(route('chat.vote-stay', props.conversation.id), {}, { preserveScroll: true });
};
</script>

<template>
    <div class="bg-app-sidebar p-4 mb-4 rounded-xl border border-app-border flex flex-wrap gap-3 justify-between items-center shadow-lg">
        <div class="flex items-center space-x-4">
            <div v-if="!isEditingName" class="flex items-center group">
                <h2 class="text-xl font-bold text-app-text">
                    {{ conversation.game_name || t('chat.private_chat') }}
                </h2>
                <button
                    v-if="canRename"
                    type="button"
                    class="ml-2 text-app-muted hover:text-app-text opacity-0 group-hover:opacity-100 transition"
                    @click="isEditingName = true"
                >
                    ✎
                </button>
            </div>
            <form v-else class="flex items-center gap-2" @submit.prevent="saveName">
                <input
                    v-model="nameForm.name"
                    type="text"
                    required
                    class="bg-app-bg border border-blue-500 rounded text-sm text-app-text px-2 py-1"
                />
                <button type="submit" :disabled="nameForm.processing" class="text-green-500 text-xs font-bold uppercase">
                    {{ t('common.save') }}
                </button>
                <button type="button" class="text-app-muted text-xs font-bold uppercase" @click="isEditingName = false">
                    {{ t('common.cancel') }}
                </button>
            </form>

            <span
                :class="[
                    'text-[10px] px-2 py-1 rounded border uppercase font-mono',
                    conversation.is_expired
                        ? 'bg-red-500/10 text-red-500 border-red-500/20'
                        : 'bg-yellow-500/10 text-yellow-500 border-yellow-500/20',
                ]"
            >
                {{ timeLeft }}
            </span>
        </div>

        <div class="flex space-x-3">
            <button
                v-if="conversation.type === 'lobby' && !conversation.is_expired"
                type="button"
                :disabled="hasVotedStay"
                :class="[
                    'px-4 py-2 rounded-lg text-xs font-bold uppercase transition',
                    hasVotedStay
                        ? 'bg-app-bg text-app-muted cursor-default'
                        : 'bg-green-600 hover:bg-green-700 text-white',
                ]"
                @click="voteStay"
            >
                {{ hasVotedStay ? t('chat.voted_stay') : t('chat.vote_stay') }}
            </button>

            <button
                type="button"
                class="px-4 py-2 border border-red-500/50 text-red-500 rounded-lg text-xs font-bold hover:bg-red-600 hover:text-white transition uppercase"
                @click="emit('request-leave')"
            >
                {{ t('chat.leave') }}
            </button>
        </div>
    </div>
</template>
