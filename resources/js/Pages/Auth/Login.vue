<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import GuestLayout from '@/Layouts/GuestLayout.vue';

const { t } = useI18n();

defineProps({
    canResetPassword: { type: Boolean, default: true },
    status: { type: String, default: '' },
});

const form = useForm({ email: '', password: '', remember: false });
const submit = () => form.post(route('login'), { onFinish: () => form.reset('password') });
</script>

<template>
    <Head :title="t('auth.login')" />

    <GuestLayout :title="t('auth.login')">
        <div
            v-if="status"
            class="mb-4 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3 text-xs font-bold text-emerald-500"
        >
            {{ status }}
        </div>

        <form class="space-y-5" @submit.prevent="submit">
            <div>
                <label class="text-[10px] text-app-muted uppercase font-black ml-1">
                    {{ t('auth.email') }}
                </label>
                <input
                    v-model="form.email"
                    type="email"
                    class="w-full bg-app-bg border border-app-border rounded-xl mt-1 text-app-text text-sm"
                    required
                    autofocus
                    autocomplete="username"
                />
                <p v-if="form.errors.email" class="text-red-500 text-[11px] font-bold mt-1">
                    {{ form.errors.email }}
                </p>
            </div>

            <div>
                <label class="text-[10px] text-app-muted uppercase font-black ml-1">
                    {{ t('auth.password') }}
                </label>
                <input
                    v-model="form.password"
                    type="password"
                    class="w-full bg-app-bg border border-app-border rounded-xl mt-1 text-app-text text-sm"
                    required
                    autocomplete="current-password"
                />
                <p v-if="form.errors.password" class="text-red-500 text-[11px] font-bold mt-1">
                    {{ form.errors.password }}
                </p>
            </div>

            <div class="flex items-center justify-between">
                <label class="flex items-center cursor-pointer">
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="rounded bg-app-bg border-app-border text-blue-600 focus:ring-0"
                    />
                    <span class="ml-2 text-xs text-app-muted font-bold uppercase tracking-wider">
                        {{ t('auth.stay_logged_in') }}
                    </span>
                </label>

                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="text-xs text-blue-500 hover:underline font-bold"
                >
                    {{ t('auth.forgot_password') }}
                </Link>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full py-4 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-black uppercase text-sm tracking-widest transition shadow-lg disabled:opacity-50"
            >
                {{ t('auth.login') }}
            </button>
        </form>

        <div class="mt-8 pt-6 border-t border-app-border text-center">
            <p class="text-xs text-app-muted font-bold uppercase">{{ t('auth.no_account') }}</p>
            <Link
                :href="route('register')"
                class="text-blue-500 font-black uppercase text-xs hover:underline mt-1 inline-block"
            >
                {{ t('auth.register') }}
            </Link>
        </div>
    </GuestLayout>
</template>
