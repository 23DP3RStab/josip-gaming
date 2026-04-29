<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    gameAccounts: Array
});

const form = useForm({
    game_name: '',
    in_game_name: '',
    rank: '',
});

const submit = () => {
    form.post(route('game-accounts.store'), {
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <Head title="Home" />

    <AuthenticatedLayout>
        <div class="p-8 max-w-4xl space-y-8">
            <h1 class="text-3xl font-black text-white">Welcome Back.</h1>

            <section class="bg-gray-800 p-6 rounded-xl border border-gray-700 shadow-lg">
                <h2 class="text-lg font-bold mb-4">Add a Game Profile</h2>
                <form @submit.prevent="submit" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <input v-model="form.game_name" type="text" placeholder="Game" class="bg-gray-900 border-none rounded text-sm" />
                    <input v-model="form.in_game_name" type="text" placeholder="IGN" class="bg-gray-900 border-none rounded text-sm" />
                    <input v-model="form.rank" type="text" placeholder="Rank" class="bg-gray-900 border-none rounded text-sm" />
                    <button class="bg-blue-600 hover:bg-blue-700 py-2 rounded font-bold text-sm">Add</button>
                </form>
            </section>

            <section class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div v-for="acc in gameAccounts" :key="acc.id" class="p-4 bg-gray-800 rounded-xl border border-gray-700">
                    <h3 class="text-blue-400 font-bold uppercase text-xs tracking-widest">{{ acc.game_name }}</h3>
                    <p class="text-xl font-bold">{{ acc.in_game_name }}</p>
                    <p class="text-gray-500 text-sm">Rank: {{ acc.rank }}</p>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
