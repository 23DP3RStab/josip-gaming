<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useQueueStore } from '@/Stores/queueStore';
import { Head, useForm, router } from '@inertiajs/vue3';

const props = defineProps({
    gameAccounts: Array
});

const queueStore = useQueueStore();

const queueForm = useForm({
    game_account_id: '',
    mood: 'casual',
    mic_required: false,
    language: 'en',
});

const toggleQueue = () => {
    if (queueStore.isInQueue) {
        router.post(route('queue.leave'), {}, {
            onSuccess: () => queueStore.stopQueue()
        });
    } else {
        queueForm.post(route('queue.join'), {
            onSuccess: () => queueStore.startQueue()
        });
    }
};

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
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Dashboard</h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

                <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                    <header>
                        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">Add Game Account</h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Link your in-game identities to find better matches.</p>
                    </header>

                    <form @submit.prevent="submit" class="mt-6 space-y-4 max-w-xl">
                        <div>
                            <label class="block text-gray-100">Game</label>
                            <input v-model="form.game_name" type="text" class="w-full bg-gray-700 border-none rounded text-white" placeholder="e.g. Counter-Strike 2" />
                        </div>
                        <div>
                            <label class="block text-gray-100">In-Game Name</label>
                            <input v-model="form.in_game_name" type="text" class="w-full bg-gray-700 border-none rounded text-white" placeholder="e.g. Player#1234" />
                        </div>
                        <div>
                            <label class="block text-gray-100">Rank</label>
                            <input v-model="form.rank" type="text" class="w-full bg-gray-700 border-none rounded text-white" placeholder="e.g. Gold Nova" />
                        </div>

                        <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            Save Account
                        </button>
                    </form>
                </div>

                <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">Find a Match</h2>

                <div class="mt-6 flex flex-wrap gap-4 items-end">
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-sm text-gray-400 mb-1">Select Account</label>
                        <select v-model="queueForm.game_account_id" class="w-full bg-gray-700 border-none rounded text-white">
                            <option value="" disabled>Choose account...</option>
                            <option v-for="acc in gameAccounts" :key="acc.id" :value="acc.id">
                                {{ acc.game_name }} ({{ acc.rank }})
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm text-gray-400 mb-1">Mood</label>
                        <select v-model="queueForm.mood" class="bg-gray-700 border-none rounded text-white">
                            <option value="casual">Casual</option>
                            <option value="competitive">Competitive</option>
                        </select>
                    </div>

                    <div class="flex items-center space-x-2 pb-3">
                        <input type="checkbox" v-model="queueForm.mic_required" class="rounded border-gray-700 bg-gray-900 text-blue-600" />
                        <label class="text-white text-sm">Mic Required</label>
                    </div>

                    <button
                        @click="toggleQueue"
                        :class="[
                            'px-8 py-3 rounded-full font-bold transition-all duration-500 shadow-lg',
                            queueStore.isInQueue
                                ? 'bg-red-500 hover:bg-red-600 animate-pulse scale-105'
                                : 'bg-green-500 hover:bg-green-600'
                        ]"
                    >
                        <span v-if="!queueStore.isInQueue">FIND MATCH</span>
                        <span v-else class="flex items-center">
                            SEARCHING... [ {{ queueStore.formatTime(queueStore.timeElapsed) }} ]
                        </span>
                    </button>
                </div>
            </div>

                <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">My Game Profiles</h2>
                    <div v-if="gameAccounts.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div v-for="account in gameAccounts" :key="account.id" class="p-4 border border-gray-700 rounded-lg bg-gray-900">
                            <h3 class="text-blue-400 font-bold">{{ account.game_name }}</h3>
                            <p class="text-gray-300">Name: {{ account.in_game_name }}</p>
                            <p class="text-gray-300">Rank: {{ account.rank }}</p>
                        </div>
                    </div>
                    <p v-else class="text-gray-400 italic">No accounts added yet.</p>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
