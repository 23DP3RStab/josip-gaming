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

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label class="block text-xs font-semibold text-app-muted mb-1">
                    {{ t('auth.email') }}
                </label>
                <input
                    v-model="form.email"
                    type="email"
                    class="w-full bg-app-bg border border-app-border rounded-xl text-app-text text-sm focus:border-blue-500 focus:ring-blue-500"
                    required
                    autofocus
                    autocomplete="username"
                />
                <p v-if="form.errors.email" class="text-red-500 text-xs font-medium mt-1">
                    {{ form.errors.email }}
                </p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-app-muted mb-1">
                    {{ t('auth.password') }}
                </label>
                <input
                    v-model="form.password"
                    type="password"
                    class="w-full bg-app-bg border border-app-border rounded-xl text-app-text text-sm focus:border-blue-500 focus:ring-blue-500"
                    required
                    autocomplete="current-password"
                />
                <p v-if="form.errors.password" class="text-red-500 text-xs font-medium mt-1">
                    {{ form.errors.password }}
                </p>
            </div>

            <div class="flex items-center justify-between pt-1">
                <label class="flex items-center cursor-pointer select-none">
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="rounded bg-app-bg border-app-border text-blue-600 focus:ring-blue-500"
                    />
                    <span class="ml-2 text-xs text-app-muted font-medium">
                        {{ t('auth.stay_logged_in') }}
                    </span>
                </label>

                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="text-xs text-blue-500 hover:underline font-semibold"
                >
                    {{ t('auth.forgot_password') }}
                </Link>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-bold uppercase text-xs tracking-wider transition shadow-lg shadow-blue-600/20 disabled:opacity-50 mt-2"
            >
                {{ t('auth.login') }}
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-app-border text-center text-xs text-app-muted">
            <span>{{ t('auth.no_account') }}</span>
            <Link
                :href="route('register')"
                class="ml-1.5 text-blue-500 font-bold hover:underline"
            >
                {{ t('auth.register') }}
            </Link>
        </div>
    </GuestLayout>
</template>
