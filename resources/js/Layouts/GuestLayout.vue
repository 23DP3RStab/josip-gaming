<script setup>
import { Link } from '@inertiajs/vue3';
import FlashToast from '@/Components/FlashToast.vue';

defineProps({
    title: { type: String, default: '' },
});
</script>

<template>
    <div class="min-h-screen bg-app-bg text-app-text flex items-center justify-center p-6 transition-colors duration-300">
        <div class="w-full max-w-md bg-app-surface border border-app-border p-8 rounded-3xl shadow-2xl">
            <div class="text-center mb-8">
                <Link :href="route('welcome')" class="inline-flex flex-col items-center">
                    <div class="w-12 h-12 bg-blue-600 rounded-2xl flex items-center justify-center font-black text-2xl text-white mb-4 shadow-lg">
                        JG
                    </div>
                </Link>
                <h1 v-if="title" class="text-2xl font-black text-app-text uppercase tracking-tighter">
                    {{ title }}
                </h1>
            </div>

            <slot />
        </div>
        <FlashToast />
    </div>
</template>
