<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppearanceSettings from '@/Components/Profile/AppearanceSettings.vue';
import GameIdentitiesSection from '@/Components/Profile/GameIdentitiesSection.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';

const { t } = useI18n();
const page = usePage();

const gameAccounts = computed(() => page.props.auth.gameAccounts || []);
const availableGames = computed(() => page.props.auth.games || []);

defineProps({
    status: { type: String, default: '' },
});
</script>

<template>
    <Head :title="t('settings.title')" />

    <AuthenticatedLayout>
        <div class="p-8 max-w-4xl mx-auto space-y-8 pb-20">
            <div class="flex justify-between items-center">
                <h1 class="text-3xl font-black text-app-text">{{ t('settings.title') }}</h1>
                <Link
                    :href="route('dashboard')"
                    class="px-4 py-2 bg-app-sidebar border border-app-border rounded-lg text-xs font-bold transition uppercase text-app-text hover:opacity-80"
                >
                    ← {{ t('settings.back') }}
                </Link>
            </div>

            <AppearanceSettings />

            <GameIdentitiesSection
                :game-accounts="gameAccounts"
                :available-games="availableGames"
            />

            <div class="p-6 bg-app-sidebar border border-app-border rounded-2xl shadow-xl">
                <UpdateProfileInformationForm :status="status" />
            </div>

            <div class="p-6 bg-app-sidebar border border-app-border rounded-2xl shadow-xl">
                <UpdatePasswordForm />
            </div>

            <div class="p-6 bg-red-900/10 border border-red-900/30 shadow sm:rounded-2xl">
                <div class="flex justify-between items-center">
                    <div>
                        <h3 class="text-red-500 font-bold">{{ t('settings.logout') }}</h3>
                        <p class="text-xs text-app-muted">{{ t('settings.logout_desc') }}</p>
                    </div>
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="bg-red-600 px-6 py-2 rounded-xl font-bold text-white text-xs hover:bg-red-700 transition uppercase"
                    >
                        {{ t('settings.logout') }}
                    </Link>
                </div>
                <div class="mt-8 pt-8 border-t border-red-900/20">
                    <DeleteUserForm class="max-w-xl" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
