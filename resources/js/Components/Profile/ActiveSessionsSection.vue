<script setup>
import { computed, nextTick, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import Modal from '@/Components/Modal.vue';

const { t } = useI18n();

const props = defineProps({
    sessions: { type: Array, default: () => [] },
    sessionDriver: { type: String, default: 'database' },
});

const revokingId = ref(null);
const confirmingLogoutOthers = ref(false);
const passwordInput = ref(null);

const otherSessionsCount = computed(
    () => props.sessions.filter((s) => !s.is_current).length,
);

const form = useForm({
    password: '',
});

const openLogoutOthersModal = () => {
    confirmingLogoutOthers.value = true;
    nextTick(() => passwordInput.value?.focus());
};

const closeLogoutOthersModal = () => {
    confirmingLogoutOthers.value = false;
    form.clearErrors();
    form.reset();
};

const logoutOtherDevices = () => {
    form.delete(route('profile.sessions.destroy-others'), {
        preserveScroll: true,
        onSuccess: () => closeLogoutOthersModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
};

const revokeSingleSession = (sessionId) => {
    revokingId.value = sessionId;
    router.delete(route('profile.sessions.destroy', sessionId), {
        preserveScroll: true,
        onFinish: () => {
            revokingId.value = null;
        },
    });
};
</script>

<template>
    <section class="p-6 bg-app-surface border border-app-border rounded-2xl shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm font-black uppercase tracking-wider text-app-text">
                        {{ t('sessions.title') }}
                    </h2>
                    <span
                        v-if="sessions.length > 1"
                        class="text-[10px] font-black px-2 py-0.5 rounded-md bg-blue-500/15 text-blue-500"
                    >
                        {{ t('sessions.multiple_badge', { count: sessions.length }) }}
                    </span>
                </div>
                <p class="text-xs text-app-muted mt-0.5">
                    {{ t('sessions.description') }}
                </p>
            </div>

            <button
                v-if="otherSessionsCount > 0"
                type="button"
                class="px-3.5 py-2 rounded-xl bg-red-600/15 border border-red-500/30 text-red-500 hover:bg-red-600 hover:text-white text-xs font-bold transition shrink-0"
                @click="openLogoutOthersModal"
            >
                {{ t('sessions.logout_others') }}
            </button>
        </div>

        <div class="space-y-2">
            <div
                v-for="session in sessions"
                :key="session.id"
                class="p-3.5 rounded-xl bg-app-bg border border-app-border flex items-center justify-between gap-3"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <div
                        :class="[
                            'w-9 h-9 shrink-0 rounded-xl flex items-center justify-center',
                            session.is_current
                                ? 'bg-emerald-500/15 text-emerald-500'
                                : 'bg-app-surface border border-app-border text-app-muted',
                        ]"
                    >
                        <!-- Mobile -->
                        <svg
                            v-if="session.device_type === 'mobile'"
                            class="w-4 h-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <rect x="6" y="2" width="12" height="20" rx="2" ry="2" />
                            <line x1="12" y1="18" x2="12.01" y2="18" />
                        </svg>
                        <!-- Tablet -->
                        <svg
                            v-else-if="session.device_type === 'tablet'"
                            class="w-4 h-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <rect x="4" y="2" width="16" height="20" rx="2" ry="2" />
                            <line x1="12" y1="18" x2="12.01" y2="18" />
                        </svg>
                        <!-- Desktop -->
                        <svg
                            v-else
                            class="w-4 h-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <rect x="2" y="3" width="20" height="14" rx="2" ry="2" />
                            <line x1="8" y1="21" x2="16" y2="21" />
                            <line x1="12" y1="17" x2="12" y2="21" />
                        </svg>
                    </div>

                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-bold text-app-text truncate">
                                {{ session.platform }} · {{ session.browser }}
                            </p>
                            <span
                                v-if="session.is_current"
                                class="text-[10px] font-black uppercase px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-500"
                            >
                                {{ t('sessions.this_device') }}
                            </span>
                        </div>
                        <p class="text-[11px] text-app-muted mt-0.5 truncate">
                            {{ session.ip_address }} ·
                            {{
                                session.is_current
                                    ? t('sessions.active_now')
                                    : t('sessions.last_active', { time: session.last_active_human })
                            }}
                        </p>
                    </div>
                </div>

                <button
                    v-if="!session.is_current"
                    type="button"
                    :disabled="revokingId === session.id"
                    class="px-3 py-1.5 rounded-lg bg-app-surface border border-app-border hover:border-red-500/50 hover:text-red-500 text-xs font-bold text-app-muted transition disabled:opacity-50 shrink-0"
                    @click="revokeSingleSession(session.id)"
                >
                    {{ t('sessions.revoke') }}
                </button>
            </div>
        </div>

        <p
            v-if="sessionDriver !== 'database'"
            class="mt-3 text-[11px] text-amber-500"
        >
            {{ t('sessions.driver_warning') }}
        </p>

        <Modal :show="confirmingLogoutOthers" max-width="md" @close="closeLogoutOthersModal">
            <form class="p-6 space-y-4" @submit.prevent="logoutOtherDevices">
                <div>
                    <h3 class="text-base font-black text-app-text">
                        {{ t('sessions.logout_others_title') }}
                    </h3>
                    <p class="mt-1 text-xs text-app-muted leading-relaxed">
                        {{ t('sessions.logout_others_desc') }}
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-app-muted mb-1">
                        {{ t('auth.password') }}
                    </label>
                    <input
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        autocomplete="current-password"
                        :placeholder="t('auth.password')"
                        class="w-full bg-app-bg border border-app-border rounded-xl text-sm text-app-text focus:border-blue-500 focus:ring-blue-500"
                        required
                    />
                    <p v-if="form.errors.password" class="mt-1 text-xs font-medium text-red-500">
                        {{ form.errors.password }}
                    </p>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        class="px-4 py-2 rounded-xl bg-app-bg border border-app-border text-xs font-bold text-app-muted hover:text-app-text transition"
                        @click="closeLogoutOthersModal"
                    >
                        {{ t('common.cancel') }}
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing || !form.password"
                        class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold transition disabled:opacity-50"
                    >
                        {{ t('sessions.logout_others') }}
                    </button>
                </div>
            </form>
        </Modal>
    </section>
</template>
