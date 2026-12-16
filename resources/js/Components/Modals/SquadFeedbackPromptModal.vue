<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputError from '@/Components/InputError.vue';
import ReputationBadge from '@/Components/ReputationBadge.vue';

const { t } = useI18n();
const page = usePage();

const props = defineProps({
    show: { type: Boolean, default: false },
    prompt: { type: Object, default: null },
    mode: { type: String, default: 'auto' }, // 'auto' | 'leave'
});

const emit = defineEmits(['close', 'skip-and-leave', 'submitted-and-left']);

const POSITIVE_TAGS = ['good_comms', 'team_player', 'friendly', 'skilled', 'shotcaller'];
const NEGATIVE_TAGS = ['toxic', 'afk_griefing', 'unresponsive', 'bad_comms'];

const currentUser = computed(() => page.props.auth?.user || {});
const isLowTrust = computed(() => currentUser.value.reputation_tier === 'low_trust');

const feedbackMagnitude = computed(() => {
    const tier = currentUser.value.reputation_tier;
    if (tier === 'trusted') return 3;
    if (tier === 'good') return 2;
    return 1;
});

const isLeaveMode = computed(() => props.mode === 'leave');
const teammates = computed(() => props.prompt?.teammates || []);

// Per-teammate draft selections keyed by teammate.id
const drafts = reactive({});
const actionProcessing = ref(false);

const form = useForm({
    conversation_id: null,
    leave_after: false,
    ratings: [],
});

const resetDrafts = () => {
    Object.keys(drafts).forEach((key) => {
        delete drafts[key];
    });
    for (const mate of teammates.value) {
        drafts[mate.id] = {
            rating: null,
            tags: [],
            comment: '',
            showNote: false,
        };
    }
    form.clearErrors();
};

// Re-initialize only when modal opens or switches to a different lobby
// so background 3-second auth reloads never wipe in-progress selections.
watch(
    [() => props.show, () => props.prompt?.conversation_id ?? null],
    ([open, convId], [prevOpen, prevConvId]) => {
        if (open && convId && (!prevOpen || convId !== prevConvId)) {
            resetDrafts();
        }
    },
    { immediate: true },
);

const getDraft = (userId) => {
    if (!drafts[userId]) {
        drafts[userId] = {
            rating: null,
            tags: [],
            comment: '',
            showNote: false,
        };
    }
    return drafts[userId];
};

const toggleRating = (userId, value) => {
    if (value === -1 && isLowTrust.value) return;
    const draft = getDraft(userId);
    if (draft.rating === value) {
        draft.rating = null;
        draft.tags = [];
        draft.comment = '';
        draft.showNote = false;
        return;
    }
    draft.rating = value;
    draft.tags = [];
};

const toggleTag = (userId, tag) => {
    const draft = getDraft(userId);
    const idx = draft.tags.indexOf(tag);
    if (idx !== -1) {
        draft.tags.splice(idx, 1);
        return;
    }
    if (draft.tags.length < 3) {
        draft.tags.push(tag);
    }
};

const selectedRatings = computed(() => {
    const list = [];
    for (const mate of teammates.value) {
        const draft = drafts[mate.id];
        if (draft && (draft.rating === 1 || draft.rating === -1)) {
            list.push({
                recipient_id: mate.id,
                rating: draft.rating,
                tags: [...draft.tags],
                comment: draft.comment?.trim() || null,
            });
        }
    }
    return list;
});

const selectedCount = computed(() => selectedRatings.value.length);

const firstError = computed(() => {
    const keys = Object.keys(form.errors);
    return keys.length > 0 ? form.errors[keys[0]] : '';
});

const submitBatch = () => {
    if (!props.prompt || selectedCount.value === 0 || form.processing || actionProcessing.value) {
        return;
    }

    form.conversation_id = props.prompt.conversation_id;
    form.leave_after = isLeaveMode.value;
    form.ratings = selectedRatings.value;

    form.post(route('feedback.batch'), {
        preserveScroll: true,
        onSuccess: () => {
            if (isLeaveMode.value) {
                emit('submitted-and-left');
            } else {
                emit('close');
            }
        },
    });
};

const dismissAutoPrompt = () => {
    if (!props.prompt || actionProcessing.value || form.processing) return;
    actionProcessing.value = true;
    router.post(
        route('feedback.prompts.dismiss', props.prompt.conversation_id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                actionProcessing.value = false;
            },
        },
    );
};

const snoozeAutoPrompt = () => {
    if (!props.prompt || actionProcessing.value || form.processing) return;
    actionProcessing.value = true;
    router.post(
        route('feedback.prompts.snooze', props.prompt.conversation_id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                actionProcessing.value = false;
            },
        },
    );
};

const handleModalClose = () => {
    if (isLeaveMode.value) {
        emit('close');
        return;
    }
    snoozeAutoPrompt();
};
</script>

<template>
    <Modal :show="show && Boolean(prompt)" max-width="lg" @close="handleModalClose">
        <div v-if="prompt" class="bg-app-surface p-6 text-app-text space-y-4">
            <!-- Header -->
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-3 min-w-0">
                    <div class="w-10 h-10 shrink-0 rounded-xl bg-blue-500/15 border border-blue-500/40 flex items-center justify-center text-blue-500">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-lg font-black text-app-text leading-tight">
                            {{ isLeaveMode ? t('feedback_prompt.leave_title') : t('feedback_prompt.auto_title') }}
                        </h2>
                        <div class="flex flex-wrap items-center gap-1.5 mt-1">
                            <span class="px-2 py-0.5 rounded-md bg-app-bg border border-app-border text-[11px] font-bold text-app-text truncate max-w-[200px]">
                                {{ prompt.game_name || t('chat.lobby') }}
                            </span>
                            <span
                                v-if="prompt.is_expired"
                                class="px-1.5 py-0.5 rounded bg-amber-500/15 border border-amber-500/40 text-[10px] font-black uppercase text-amber-500"
                            >
                                {{ t('chat.expired') }}
                            </span>
                            <span class="text-[11px] text-app-muted">
                                {{ t('feedback.anonymous_note') }}
                            </span>
                        </div>
                    </div>
                </div>

                <span class="shrink-0 px-2.5 py-1 rounded-lg bg-app-bg border border-app-border text-[11px] font-mono font-black text-app-text">
                    {{ isLowTrust ? t('feedback.low_trust_weight_badge') : `±${feedbackMagnitude}` }}
                </span>
            </div>

            <p class="text-xs text-app-muted">
                {{ isLeaveMode ? t('feedback_prompt.leave_subtitle') : t('feedback_prompt.auto_subtitle') }}
            </p>

            <p
                v-if="isLowTrust"
                class="p-2.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-[11px] text-amber-500"
            >
                {{ t('feedback.low_trust_negative_hint') }}
            </p>

            <!-- Teammate Rows -->
            <div class="space-y-2.5 max-h-[50vh] overflow-y-auto custom-scrollbar pr-1">
                <div
                    v-for="mate in teammates"
                    :key="mate.id"
                    :class="[
                        'p-3.5 rounded-xl border transition space-y-3',
                        getDraft(mate.id).rating === 1
                            ? 'bg-emerald-500/5 border-emerald-500/40'
                            : getDraft(mate.id).rating === -1
                                ? 'bg-red-500/5 border-red-500/40'
                                : 'bg-app-bg border-app-border',
                    ]"
                >
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="text-sm font-black text-app-text truncate">
                                {{ mate.name }}
                            </span>
                            <ReputationBadge
                                :score="mate.reputation_score ?? 50"
                                :tier="mate.reputation_tier"
                                size="sm"
                            />
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <button
                                type="button"
                                :aria-label="t('feedback.positive')"
                                :class="[
                                    'px-3 py-1.5 rounded-lg border text-xs font-black flex items-center gap-1.5 transition',
                                    getDraft(mate.id).rating === 1
                                        ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm'
                                        : 'bg-app-surface border-app-border text-app-muted hover:text-emerald-500 hover:border-emerald-500/50',
                                ]"
                                @click="toggleRating(mate.id, 1)"
                            >
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M7 10v12" />
                                    <path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z" />
                                </svg>
                                <span class="font-mono">+{{ feedbackMagnitude }}</span>
                            </button>

                            <button
                                type="button"
                                :disabled="isLowTrust"
                                :aria-label="t('feedback.negative')"
                                :class="[
                                    'px-3 py-1.5 rounded-lg border text-xs font-black flex items-center gap-1.5 transition disabled:opacity-35 disabled:cursor-not-allowed',
                                    getDraft(mate.id).rating === -1
                                        ? 'bg-red-600 text-white border-red-600 shadow-sm'
                                        : 'bg-app-surface border-app-border text-app-muted hover:text-red-500 hover:border-red-500/50',
                                ]"
                                @click="toggleRating(mate.id, -1)"
                            >
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17 14V2" />
                                    <path d="M9 18.12 10 14H4.17a2 2 0 0 1-1.92-2.56l2.33-8A2 2 0 0 1 6.5 2H20a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-2.76a2 2 0 0 0-1.79 1.11L12 22a3.13 3.13 0 0 1-3-3.88Z" />
                                </svg>
                                <span class="font-mono">
                                    {{ isLowTrust ? '—' : `-${feedbackMagnitude}` }}
                                </span>
                            </button>
                        </div>
                    </div>

                    <!-- Expanded Tags + Optional Private Note when a rating is selected -->
                    <div
                        v-if="getDraft(mate.id).rating !== null"
                        class="pt-2 border-t border-app-border/60 space-y-2"
                    >
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button
                                v-for="tag in (getDraft(mate.id).rating === -1 ? NEGATIVE_TAGS : POSITIVE_TAGS)"
                                :key="tag"
                                type="button"
                                :class="[
                                    'px-2 py-0.5 rounded-md text-[11px] font-bold border transition',
                                    getDraft(mate.id).tags.includes(tag)
                                        ? getDraft(mate.id).rating === 1
                                            ? 'bg-emerald-600 text-white border-emerald-600'
                                            : 'bg-red-600 text-white border-red-600'
                                        : 'bg-app-surface text-app-muted border-app-border hover:text-app-text',
                                ]"
                                @click="toggleTag(mate.id, tag)"
                            >
                                {{ t(`feedback.tags.${tag}`) }}
                            </button>

                            <button
                                type="button"
                                class="ml-auto text-[10px] font-bold text-app-muted hover:text-app-text underline"
                                @click="getDraft(mate.id).showNote = !getDraft(mate.id).showNote"
                            >
                                {{
                                    getDraft(mate.id).showNote
                                        ? t('feedback_prompt.hide_note')
                                        : t('feedback_prompt.add_note')
                                }}
                            </button>
                        </div>

                        <textarea
                            v-if="getDraft(mate.id).showNote"
                            v-model="getDraft(mate.id).comment"
                            rows="2"
                            maxlength="300"
                            :placeholder="t('feedback.comment_placeholder')"
                            class="w-full rounded-lg border border-app-border bg-app-surface text-xs text-app-text focus:border-blue-500 focus:ring-blue-500"
                        />
                    </div>
                </div>
            </div>

            <InputError :message="firstError" />

            <!-- Footer Actions -->
            <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-app-border">
                <template v-if="isLeaveMode">
                    <SecondaryButton
                        type="button"
                        :disabled="form.processing"
                        @click="emit('close')"
                    >
                        {{ t('common.cancel') }}
                    </SecondaryButton>

                    <div class="flex items-center gap-2">
                        <SecondaryButton
                            type="button"
                            :disabled="form.processing"
                            @click="emit('skip-and-leave')"
                        >
                            {{ t('feedback_prompt.skip_and_leave') }}
                        </SecondaryButton>

                        <PrimaryButton
                            type="button"
                            :disabled="selectedCount === 0 || form.processing"
                            @click="submitBatch"
                        >
                            {{
                                selectedCount > 0
                                    ? t('feedback_prompt.submit_and_leave_count', { count: selectedCount })
                                    : t('feedback_prompt.submit_and_leave')
                            }}
                        </PrimaryButton>
                    </div>
                </template>

                <template v-else>
                    <div class="flex items-center gap-2">
                        <SecondaryButton
                            type="button"
                            :disabled="actionProcessing || form.processing"
                            @click="dismissAutoPrompt"
                        >
                            {{ t('feedback_prompt.skip') }}
                        </SecondaryButton>

                        <SecondaryButton
                            type="button"
                            :disabled="actionProcessing || form.processing"
                            @click="snoozeAutoPrompt"
                        >
                            {{ t('feedback_prompt.remind_later') }}
                        </SecondaryButton>
                    </div>

                    <PrimaryButton
                        type="button"
                        :disabled="selectedCount === 0 || actionProcessing || form.processing"
                        @click="submitBatch"
                    >
                        {{
                            selectedCount > 0
                                ? t('feedback_prompt.submit_count', { count: selectedCount })
                                : t('feedback_prompt.submit')
                        }}
                    </PrimaryButton>
                </template>
            </div>
        </div>
    </Modal>
</template>
