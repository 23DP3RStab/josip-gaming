<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
defineProps({ status: String });

const form = useForm({ email: '', password: '', remember: false });
const submit = () => form.post(route('login'), { onFinish: () => form.reset('password') });
</script>

<template>
    <Head :title="t('auth.login')" />
    <div class="min-h-screen bg-gray-950 flex items-center justify-center p-6">
        <div class="w-full max-w-md bg-gray-900 border border-gray-800 p-8 rounded-3xl shadow-2xl">
            <div class="text-center mb-8">
                <div class="w-12 h-12 bg-blue-600 rounded-2xl mx-auto flex items-center justify-center font-black text-2xl mb-4">JG</div>
                <h1 class="text-2xl font-black text-white uppercase tracking-tighter">{{ t('auth.login') }}</h1>
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <div>
                    <label class="text-[10px] text-gray-500 uppercase font-black ml-1">{{ t('auth.email') }}</label>
                    <input v-model="form.email" type="email" class="w-full bg-gray-800 border-none rounded-xl mt-1 text-white text-sm" required autofocus />
                    <p v-if="form.errors.email" class="text-red-500 text-[10px] font-bold mt-1 uppercase">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label class="text-[10px] text-gray-500 uppercase font-black ml-1">{{ t('auth.password') }}</label>
                    <input v-model="form.password" type="password" class="w-full bg-gray-800 border-none rounded-xl mt-1 text-white text-sm" required />
                    <p v-if="form.errors.password" class="text-red-500 text-[10px] font-bold mt-1 uppercase">{{ form.errors.password }}</p>
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center cursor-pointer">
                        <input type="checkbox" v-model="form.remember" class="rounded bg-gray-800 border-gray-700 text-blue-600 focus:ring-0" />
                        <span class="ml-2 text-xs text-gray-500 font-bold uppercase tracking-widest">Stay Logged In</span>
                    </label>
                </div>

                <button type="submit" :disabled="form.processing" class="w-full py-4 bg-blue-600 hover:bg-blue-700 rounded-xl font-black uppercase text-sm tracking-widest transition shadow-lg">
                    {{ t('auth.login') }}
                </button>
            </form>

            <div class="mt-8 pt-8 border-t border-gray-800 text-center">
                <p class="text-xs text-gray-500 font-bold uppercase">{{ t('auth.no_account') }}</p>
                <Link :href="route('register')" class="text-blue-500 font-black uppercase text-xs hover:underline mt-1 inline-block">{{ t('auth.register') }}</Link>
            </div>
        </div>
    </div>
</template>
