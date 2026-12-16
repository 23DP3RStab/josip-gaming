<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

defineProps({
    invites: { type: Array, default: () => [] },
    disabled: { type: Boolean, default: false },
});

const processingPartyId = ref(null);
const errorMessage = ref('');

const acceptInvite = (partyId) => {
    if (processingPartyId.value) return;
    processingPartyId.value = partyId;
    errorMessage.value = '';

    router.post(
        route('party.accept', partyId),
        {},
        {
            preserveScroll: true,
            onError: (errors) => {
                errorMessage.value = Object.values(errors)[0] || '';
            },
            onFinish: () => {
                processingPartyId.value = null;
            },
        },
    );
};

const declineInvite = (partyId) => {
    if (processingPartyId.value) return;
    processingPartyId.value = partyId;
    errorMessage.value = '';

    router.post(
        route('party.decline', partyId),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                processingPartyId.value = null;
            },
        },
    );
};
</script>

<template>
    <div v-if="invites.length > 0" class="space-y-2.5">
        <div
            v-for="invite in invites"
            :key="invite.party_id"
            class="p-3.5 rounded-2xl bg-indigo-600/10 border border-indigo-500/40 space-y-2.5 shadow-sm"
        >
            <div class="flex items-center justify-between gap-2">
                <span class="inline-flex items-center gap-1.5 text-[10px] font-black uppercase tracking-widest text-indigo-400">
                    <span class="w-2 h-2 rounded-full bg-indigo-400 animate-pulse" />
                    {{ t('party.invite_badge') }}
                </span>
                <span class="text-[10px] font-mono font-bold text-app-muted">
                    {{ invite.accepted_count }}/{{ invite.lobby_size }}
                </span>
            </div>

            <div class="space-y-0.5">
                <p class="text-xs font-black text-app-text truncate">
                    {{ t('party.invited_by', { name: invite.leader_name }) }}
                </p>
                <p class="text-[11px] text-app-muted truncate">
                    {{ invite.game_name }} · {{ t(`sidebar.${invite.mood}`) }} · {{ invite.language.toUpperCase() }}
                </p>
            </div>

            <p v-if="errorMessage" class="text-[11px] text-red-400 leading-snug">
                {{ errorMessage }}
            </p>

            <div class="grid grid-cols-2 gap-1.5">
                <button
                    type="button"
                    :disabled="disabled || processingPartyId === invite.party_id"
                    class="py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-black text-[11px] uppercase transition disabled:opacity-50"
                    @click="acceptInvite(invite.party_id)"
                >
                    {{ t('party.accept') }}
                </button>
                <button
                    type="button"
                    :disabled="processingPartyId === invite.party_id"
                    class="py-1.5 rounded-lg bg-app-surface hover:bg-app-bg border border-app-border text-app-muted hover:text-app-text font-bold text-[11px] uppercase transition disabled:opacity-50"
                    @click="declineInvite(invite.party_id)"
                >
                    {{ t('party.decline') }}
                </button>
            </div>
        </div>
    </div>
</template>
