<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppearanceSettings from '@/Components/Profile/AppearanceSettings.vue';
import GameIdentitiesSection from '@/Components/Profile/GameIdentitiesSection.vue';
import ActiveSessionsSection from '@/Components/Profile/ActiveSessionsSection.vue';
import BlockedUsersSection from '@/Components/Profile/BlockedUsersSection.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import { useTabStore } from '@/Stores/tabStore';
import { useQueueStore } from '@/Stores/queueStore';

const { t } = useI18n();
const page = usePage();
const tabStore = useTabStore();
const queueStore = useQueueStore();

const gameAccounts = computed(() => page.props.auth.gameAccounts || []);
const availableGames = computed(() => page.props.auth.games || []);

defineProps({
    status: { type: String, default: '' },
    sessions: { type: Array, default: () => [] },
    blockedUsers: { type: Array, default: () => [] },
    sessionDriver: { type: String, default: 'database' },
});

const logout = () => {
    tabStore.reset();
    queueStore.resetForUser(null);
    router.post(route('logout'));
};
</script>

<template>
    <Head :title="t('settings.title')" />

    <AuthenticatedLayout>
        <div class="p-8 max-w-4xl mx-auto space-y-6 pb-20">
            <div class="flex justify-between items-center">
                <h1 class="text-2xl font-black tracking-tight text-app-text">{{ t('settings.title') }}</h1>
                <Link
                    :href="route('dashboard')"
                    class="px-4 py-2 bg-app-surface border border-app-border rounded-xl text-xs font-bold transition uppercase text-app-text hover:border-blue-500/50"
                >
                    ← {{ t('settings.back') }}
                </Link>
            </div>

            <AppearanceSettings />

            <GameIdentitiesSection
                :game-accounts="gameAccounts"
                :available-games="availableGames"
            />

            <div class="p-6 bg-app-surface border border-app-border rounded-2xl shadow-sm">
                <UpdateProfileInformationForm :status="status" />
            </div>

            <div class="p-6 bg-app-surface border border-app-border rounded-2xl shadow-sm">
                <UpdatePasswordForm />
            </div>

            <ActiveSessionsSection
                :sessions="sessions"
                :session-driver="sessionDriver"
            />

            <BlockedUsersSection :blocked-users="blockedUsers" />

            <div class="p-6 bg-red-500/5 border border-red-500/25 rounded-2xl">
                <div class="flex flex-wrap gap-4 justify-between items-center">
                    <div>
                        <h3 class="text-red-500 font-bold">{{ t('settings.logout') }}</h3>
                        <p class="text-xs text-app-muted mt-0.5">{{ t('settings.logout_desc') }}</p>
                    </div>
                    <button
                        type="button"
                        class="bg-red-600 px-5 py-2 rounded-xl font-bold text-white text-xs hover:bg-red-700 transition uppercase"
                        @click="logout"
                    >
                        {{ t('settings.logout') }}
                    </button>
                </div>
                <div class="mt-6 pt-6 border-t border-red-500/20">
                    <DeleteUserForm class="max-w-xl" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
