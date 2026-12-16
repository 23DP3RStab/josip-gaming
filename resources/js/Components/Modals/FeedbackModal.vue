<script setup>
import { computed, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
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
    user: { type: Object, default: null },
    conversationId: { type: Number, default: null },
});

const emit = defineEmits(['close']);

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

const isEditing = computed(() => Boolean(props.user?.my_feedback));

const form = useForm({
    recipient_id: null,
    conversation_id: null,
    rating: 1,
    tags: [],
    comment: '',
});

const availableTags = computed(() =>
    form.rating === -1 ? NEGATIVE_TAGS : POSITIVE_TAGS,
);

watch(
    () => props.show,
    (open) => {
        if (open && props.user) {
            form.clearErrors();
            const existing = props.user.my_feedback;
            form.recipient_id = props.user.id;
            form.conversation_id = props.conversationId;
            form.rating = existing ? existing.rating : 1;
            form.tags = existing?.tags ? [...existing.tags] : [];
            form.comment = existing?.comment || '';
        }
    },
);

const selectRating = (val) => {
    if (val === -1 && isLowTrust.value) return;
    if (form.rating !== val) {
        form.rating = val;
        form.tags = [];
    }
};

const toggleTag = (tag) => {
    const idx = form.tags.indexOf(tag);
    if (idx !== -1) {
        form.tags.splice(idx, 1);
        return;
    }
    if (form.tags.length < 3) {
        form.tags.push(tag);
    }
};

const submit = () => {
    form.post(route('feedback.store'), {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
};
</script>

<template>
    <Modal :show="show" max-width="md" @close="emit('close')">
        <form
            v-if="user"
            class="bg-app-surface p-6 text-app-text space-y-4"
            @submit.prevent="submit"
        >
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-black text-app-text flex flex-wrap items-center gap-2">
                        <span>
                            {{
                                isEditing
                                    ? t('feedback.edit_title', { name: user.name })
                                    : t('feedback.rate_title', { name: user.name })
                            }}
                        </span>
                        <ReputationBadge
                            :score="user.reputation_score ?? 50"
                            :tier="user.reputation_tier"
                            size="sm"
                        />
                    </h2>
                    <p class="text-[11px] text-app-muted mt-0.5">
                        {{ t('feedback.anonymous_note') }}
                    </p>
                </div>
            </div>

            <div class="p-3 rounded-xl bg-app-bg border border-app-border text-[11px] text-app-muted flex items-center justify-between gap-2">
                <span>{{ t('feedback.your_weight_label') }}</span>
                <span class="font-mono font-black text-app-text">
                    {{
                        isLowTrust
                            ? t('feedback.low_trust_weight_badge')
                            : `±${feedbackMagnitude}`
                    }}
                </span>
            </div>

            <!-- Positive / Negative Toggle -->
            <div class="grid grid-cols-2 gap-2.5">
                <button
                    type="button"
                    :class="[
                        'p-3.5 rounded-xl border text-left transition flex items-center gap-2.5',
                        form.rating === 1
                            ? 'bg-emerald-500/15 border-emerald-500 text-emerald-500 ring-1 ring-emerald-500'
                            : 'bg-app-bg border-app-border text-app-muted hover:text-app-text',
                    ]"
                    @click="selectRating(1)"
                >
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M7 10v12" />
                        <path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z" />
                    </svg>
                    <div>
                        <p class="text-xs font-black uppercase">{{ t('feedback.positive') }}</p>
                        <p class="text-[10px] opacity-80 font-mono">+{{ feedbackMagnitude }}</p>
                    </div>
                </button>

                <button
                    type="button"
                    :disabled="isLowTrust"
                    :class="[
                        'p-3.5 rounded-xl border text-left transition flex items-center gap-2.5 disabled:opacity-40 disabled:cursor-not-allowed',
                        form.rating === -1
                            ? 'bg-red-500/15 border-red-500 text-red-500 ring-1 ring-red-500'
                            : 'bg-app-bg border-app-border text-app-muted hover:text-app-text',
                    ]"
                    @click="selectRating(-1)"
                >
                    <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M17 14V2" />
                        <path d="M9 18.12 10 14H4.17a2 2 0 0 1-1.92-2.56l2.33-8A2 2 0 0 1 6.5 2H20a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-2.76a2 2 0 0 0-1.79 1.11L12 22a3.13 3.13 0 0 1-3-3.88Z" />
                    </svg>
                    <div>
                        <p class="text-xs font-black uppercase">{{ t('feedback.negative') }}</p>
                        <p class="text-[10px] opacity-80 font-mono">
                            {{ isLowTrust ? t('feedback.locked') : `-${feedbackMagnitude}` }}
                        </p>
                    </div>
                </button>
            </div>

            <p v-if="isLowTrust" class="text-[11px] text-amber-500">
                {{ t('feedback.low_trust_negative_hint') }}
            </p>
            <InputError :message="form.errors.rating" />
            <InputError :message="form.errors.recipient_id" />
            <InputError :message="form.errors.conversation_id" />

            <!-- Optional Tags (max 3) -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label class="text-[10px] font-black uppercase tracking-wider text-app-muted">
                        {{ t('feedback.tags_label') }}
                    </label>
                    <span class="text-[10px] text-app-muted font-mono">
                        {{ form.tags.length }}/3
                    </span>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="tag in availableTags"
                        :key="tag"
                        type="button"
                        :class="[
                            'px-2.5 py-1 rounded-lg text-[11px] font-bold border transition',
                            form.tags.includes(tag)
                                ? form.rating === 1
                                    ? 'bg-emerald-600 text-white border-emerald-600'
                                    : 'bg-red-600 text-white border-red-600'
                                : 'bg-app-bg text-app-muted border-app-border hover:text-app-text',
                        ]"
                        @click="toggleTag(tag)"
                    >
                        {{ t(`feedback.tags.${tag}`) }}
                    </button>
                </div>
                <InputError :message="form.errors.tags" />
            </div>

            <!-- Optional Private Note -->
            <div>
                <label class="block text-[10px] font-black uppercase tracking-wider text-app-muted mb-1">
                    {{ t('feedback.comment_label') }}
                </label>
                <textarea
                    v-model="form.comment"
                    rows="2"
                    maxlength="300"
                    :placeholder="t('feedback.comment_placeholder')"
                    class="w-full rounded-xl border border-app-border bg-app-bg text-xs text-app-text focus:border-blue-500 focus:ring-blue-500"
                />
                <InputError :message="form.errors.comment" class="mt-1" />
            </div>

            <div class="flex justify-end gap-2.5 pt-2 border-t border-app-border">
                <SecondaryButton type="button" @click="emit('close')">
                    {{ t('common.cancel') }}
                </SecondaryButton>
                <PrimaryButton type="submit" :disabled="form.processing">
                    {{ isEditing ? t('feedback.update_btn') : t('feedback.submit_btn') }}
                </PrimaryButton>
            </div>
        </form>
    </Modal>
</template>
