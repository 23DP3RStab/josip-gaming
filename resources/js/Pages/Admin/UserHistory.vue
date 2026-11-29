<script setup>
import { ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserHistorySummary from '@/Components/Admin/UserHistorySummary.vue';
import UserHistoryTimeline from '@/Components/Admin/UserHistoryTimeline.vue';
import BanUserModal from '@/Components/Modals/BanUserModal.vue';

const { t } = useI18n();
const page = usePage();

const props = defineProps({
    targetUser: { type: Object, required: true },
    summary: { type: Object, required: true },
    timeline: { type: Array, default: () => [] },
});

const currentUserId = page.props.auth.user.id;
const showBanModal = ref(false);

const toggleRole = () => {
    router.patch(route('admin.user.role', props.targetUser.id), {}, { preserveScroll: true });
};

const unban = () => {
    router.post(route('admin.user.unban', props.targetUser.id), {}, { preserveScroll: true });
};

const unmute = () => {
    router.post(route('admin.user.unmute', props.targetUser.id), {}, { preserveScroll: true });
};
</script>

<template>
    <Head :title="`${targetUser.name} - ${t('admin.history.page_title')}`" />

    <AuthenticatedLayout>
        <div class="p-8 max-w-6xl mx-auto space-y-6 pb-20">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <Link
                    :href="route('admin.dashboard', { tab: 'users' })"
                    class="px-4 py-2 bg-app-surface border border-app-border rounded-lg text-xs font-bold uppercase text-app-text hover:opacity-80 transition"
                >
                    ← {{ t('admin.history.back_to_admin') }}
                </Link>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-if="targetUser.id !== currentUserId"
                        type="button"
                        class="px-3 py-1.5 rounded-lg border border-app-border bg-app-surface text-xs font-bold uppercase text-app-text hover:border-blue-500 transition"
                        @click="toggleRole"
                    >
                        {{ t('admin.users.role') }}
                    </button>

                    <button
                        v-if="targetUser.is_muted"
                        type="button"
                        class="px-3 py-1.5 rounded-lg bg-orange-600 text-white text-xs font-bold uppercase hover:bg-orange-500 transition"
                        @click="unmute"
                    >
                        {{ t('admin.users.unmute') }}
                    </button>

                    <button
                        v-if="!targetUser.is_banned && targetUser.id !== currentUserId"
                        type="button"
                        class="px-3 py-1.5 rounded-lg bg-red-600 text-white text-xs font-bold uppercase hover:bg-red-500 transition"
                        @click="showBanModal = true"
                    >
                        {{ t('admin.users.ban') }}
                    </button>

                    <button
                        v-else-if="targetUser.is_banned"
                        type="button"
                        class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold uppercase hover:bg-emerald-500 transition"
                        @click="unban"
                    >
                        {{ t('admin.users.unban') }}
                    </button>
                </div>
            </div>

            <!-- User Profile Header -->
            <div class="bg-app-surface p-6 rounded-2xl border border-app-border shadow-lg flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-2xl bg-blue-600 flex items-center justify-center font-black text-xl text-white shadow-lg">
                        {{ targetUser.name.substring(0, 2).toUpperCase() }}
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-2xl font-black text-app-text">{{ targetUser.name }}</h1>
                            <span
                                :class="[
                                    'text-[10px] font-black uppercase px-2 py-0.5 rounded-full',
                                    targetUser.role === 'admin'
                                        ? 'bg-blue-500/15 text-blue-500'
                                        : 'bg-app-bg text-app-muted',
                                ]"
                            >
                                {{ targetUser.role }}
                            </span>
                            <span
                                v-if="targetUser.is_banned"
                                class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-red-500/15 text-red-500"
                            >
                                {{
                                    targetUser.is_permanently_banned
                                        ? t('admin.users.perm_banned')
                                        : t('admin.users.banned')
                                }}
                            </span>
                            <span
                                v-else-if="targetUser.is_muted"
                                class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-orange-500/15 text-orange-400"
                            >
                                {{ t('admin.users.muted') }}
                            </span>
                            <span
                                v-else
                                class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-500"
                            >
                                {{ t('admin.users.active') }}
                            </span>
                        </div>

                        <p class="text-xs text-app-muted mt-1">
                            {{ targetUser.email }} · {{ t('admin.users.joined_col') }}:
                            {{ new Date(targetUser.created_at).toLocaleDateString() }}
                        </p>

                        <p v-if="targetUser.is_banned && targetUser.ban_reason" class="text-xs text-red-400 mt-1">
                            {{ t('admin.users.ban_reason') }}: {{ targetUser.ban_reason }}
                        </p>
                        <p v-else-if="targetUser.is_muted && targetUser.mute_reason" class="text-xs text-orange-400 mt-1">
                            {{ t('admin.users.muted') }}: {{ targetUser.mute_reason }}
                        </p>
                    </div>
                </div>
            </div>

            <UserHistorySummary :summary="summary" />

            <UserHistoryTimeline :timeline="timeline" />
        </div>

        <BanUserModal :show="showBanModal" :user="targetUser" @close="showBanModal = false" />
    </AuthenticatedLayout>
</template>
