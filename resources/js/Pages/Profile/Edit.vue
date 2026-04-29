<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';

const props = defineProps({
    mustVerifyEmail: Boolean,
    status: String,
    gameAccounts: Array
});

const gameForm = useForm({ game_name: '', in_game_name: '', rank: '' });

const addGame = () => {
    gameForm.post(route('game-accounts.store'), { onSuccess: () => gameForm.reset() });
};
</script>

<template>
    <Head title="Settings" />
    <AuthenticatedLayout>
        <div class="p-8 max-w-4xl space-y-12">
            <div>
                <h1 class="text-3xl font-black text-white">App Settings</h1>
                <p class="text-gray-500">Configure your identity and account preferences.</p>
            </div>

            <section class="bg-gray-800 p-6 rounded-2xl border border-gray-700 shadow-xl">
                <h2 class="text-lg font-bold mb-4 flex items-center">
                    <span class="mr-2">🎮</span> Game Profiles
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div v-for="acc in gameAccounts" :key="acc.id" class="p-4 bg-gray-900 rounded-xl border border-gray-700 flex justify-between items-center">
                        <div>
                            <p class="text-[10px] text-blue-500 font-bold uppercase tracking-widest">{{ acc.game_name }}</p>
                            <p class="font-bold">{{ acc.in_game_name }}</p>
                            <p class="text-xs text-gray-500">Rank: {{ acc.rank }}</p>
                        </div>
                    </div>
                </div>

                <form @submit.prevent="addGame" class="grid grid-cols-1 md:grid-cols-4 gap-3 bg-gray-900 p-4 rounded-xl">
                    <input v-model="gameForm.game_name" placeholder="Game" class="bg-gray-800 border-none rounded-lg text-xs" />
                    <input v-model="gameForm.in_game_name" placeholder="IGN" class="bg-gray-800 border-none rounded-lg text-xs" />
                    <input v-model="gameForm.rank" placeholder="Rank" class="bg-gray-800 border-none rounded-lg text-xs" />
                    <button class="bg-blue-600 hover:bg-blue-700 py-2 rounded-lg font-bold text-xs uppercase">Add</button>
                </form>
            </section>

            <div class="space-y-6">
                <div class="p-6 bg-gray-800 border border-gray-700 shadow sm:rounded-2xl"><UpdateProfileInformationForm :must-verify-email="mustVerifyEmail" :status="status" class="max-w-xl" /></div>
                <div class="p-6 bg-gray-800 border border-gray-700 shadow sm:rounded-2xl"><UpdatePasswordForm class="max-w-xl" /></div>

                <div class="p-6 bg-red-900/10 border border-red-900/30 shadow sm:rounded-2xl">
                    <div class="flex justify-between items-center">
                        <div>
                            <h3 class="text-red-500 font-bold">End Session</h3>
                            <p class="text-xs text-gray-500">Sign out of your Josip Gaming account.</p>
                        </div>
                        <Link :href="route('logout')" method="post" as="button" class="bg-red-600 px-6 py-2 rounded-xl font-bold text-white text-xs hover:bg-red-700 transition">LOGOUT</Link>
                    </div>
                    <div class="mt-8 pt-8 border-t border-red-900/20"><DeleteUserForm class="max-w-xl" /></div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
