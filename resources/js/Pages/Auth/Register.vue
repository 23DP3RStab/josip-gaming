<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { computed } from 'vue'; // ADDED

const { t } = useI18n();

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const requirements = computed(() => {
    return [
        {
            label: t('auth.password_requirements.length'),
            met: form.password.length >= 8
        },
        {
            label: t('auth.password_requirements.mixed'),
            met: /[a-z]/.test(form.password) && /[A-Z]/.test(form.password)
        },
        {
            label: t('auth.password_requirements.number'),
            met: /[0-9]/.test(form.password)
        },
        {
            label: t('auth.password_requirements.symbol'),
            met: /[^A-Za-z0-9]/.test(form.password)
        },
    ];
});

const submit = () => form.post(route('register'), { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head :title="t('auth.register')" />
    <div class="min-h-screen bg-gray-950 flex items-center justify-center p-6">
        <div class="w-full max-w-md bg-gray-900 border border-gray-700 p-8 rounded-3xl shadow-2xl">
            <div class="text-center mb-8">
                <div class="w-12 h-12 bg-blue-600 rounded-2xl mx-auto flex items-center justify-center font-black text-2xl mb-4">JG</div>
                <h1 class="text-2xl font-black text-white uppercase tracking-tighter">{{ t('auth.register') }}</h1>
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <label class="text-[10px] text-gray-500 uppercase font-black ml-1">{{ t('auth.name') }}</label>
                    <input v-model="form.name" type="text" class="w-full bg-gray-800 border-none rounded-xl mt-1 text-white text-sm" required autofocus />
                    <p v-if="form.errors.name" class="text-red-500 text-[10px] font-bold mt-1 uppercase">{{ form.errors.name }}</p>
                </div>

                <div>
                    <label class="text-[10px] text-gray-500 uppercase font-black ml-1">{{ t('auth.email') }}</label>
                    <input v-model="form.email" type="email" class="w-full bg-gray-800 border-none rounded-xl mt-1 text-white text-sm" required />
                    <p v-if="form.errors.email" class="text-red-500 text-[10px] font-bold mt-1 uppercase">{{ form.errors.email }}</p>
                </div>

                <div>
                    <label class="text-[10px] text-gray-500 uppercase font-black ml-1">{{ t('auth.password') }}</label>
                    <input v-model="form.password" type="password" class="w-full bg-gray-800 border-none rounded-xl mt-1 text-white text-sm" required />

                    <div class="mt-3 space-y-1 px-1">
                        <div v-for="(req, index) in requirements" :key="index" class="flex items-center space-x-2">
                            <div :class="['w-1.5 h-1.5 rounded-full transition-colors', req.met ? 'bg-green-500 shadow-[0_0_8px_rgba(34,197,94,0.6)]' : 'bg-gray-700']"></div>
                            <span :class="['text-[10px] font-bold uppercase transition-colors', req.met ? 'text-gray-300' : 'text-gray-600']">
                                {{ req.label }}
                            </span>
                        </div>
                    </div>

                    <p v-if="form.errors.password" class="text-red-500 text-[10px] font-bold mt-2 uppercase">{{ form.errors.password }}</p>
                </div>

                <div>
                    <label class="text-[10px] text-gray-500 uppercase font-black ml-1">{{ t('auth.confirm_password') }}</label>
                    <input v-model="form.password_confirmation" type="password" class="w-full bg-gray-800 border-none rounded-xl mt-1 text-white text-sm" required />
                </div>

                <button type="submit" :disabled="form.processing" class="w-full py-4 bg-blue-600 hover:bg-blue-700 rounded-xl font-black uppercase text-sm tracking-widest transition shadow-lg mt-4">
                    {{ t('auth.register') }}
                </button>
            </form>

            <div class="mt-8 pt-8 border-t border-gray-800 text-center">
                <p class="text-xs text-gray-500 font-bold uppercase">{{ t('auth.already_registered') }}</p>
                <Link :href="route('login')" class="text-blue-500 font-black uppercase text-xs hover:underline mt-1 inline-block">{{ t('auth.login') }}</Link>
            </div>
        </div>
    </div>
</template>
