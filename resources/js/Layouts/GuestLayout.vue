<script setup>
import { Link } from '@inertiajs/vue3';
import FlashToast from '@/Components/FlashToast.vue';
import ThemeLangSwitcher from '@/Components/ThemeLangSwitcher.vue';

defineProps({
    title: { type: String, default: '' },
});
</script>

<template>
    <div class="min-h-screen bg-app-bg text-app-text flex flex-col transition-colors duration-300">
        <header class="w-full max-w-6xl mx-auto px-6 py-5 flex items-center justify-between">
            <Link :href="route('welcome')" class="inline-flex items-center gap-2.5 group">
                <div class="w-9 h-9 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center font-black text-sm text-white shadow-lg shadow-blue-600/20 group-hover:scale-105 transition">
                    JG
                </div>
                <span class="text-base font-black tracking-tight uppercase text-app-text">
                    Josip Gaming
                </span>
            </Link>

            <ThemeLangSwitcher />
        </header>

        <main class="flex-1 flex items-center justify-center p-6">
            <div class="w-full max-w-md bg-app-surface border border-app-border p-8 rounded-2xl shadow-xl">
                <div class="text-center mb-7">
                    <h1 v-if="title" class="text-2xl font-black text-app-text tracking-tight">
                        {{ title }}
                    </h1>
                </div>

                <slot />
            </div>
        </main>

        <FlashToast />
    </div>
</template>
