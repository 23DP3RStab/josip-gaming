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
        </div>
    </AuthenticatedLayout>
</template>
