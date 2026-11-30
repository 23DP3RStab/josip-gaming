<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import GuestLayout from '@/Layouts/GuestLayout.vue';

const { t } = useI18n();

defineProps({
    status: { type: String, default: '' },
});

const form = useForm({ email: '' });

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <Head :title="t('auth.forgot_password_title')" />

    <GuestLayout :title="t('auth.forgot_password_title')">
        <p class="mb-6 text-xs text-app-muted text-center leading-relaxed">
            {{ t('auth.forgot_password_desc') }}
        </p>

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

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-bold uppercase text-xs tracking-wider transition shadow-lg shadow-blue-600/20 disabled:opacity-50"
            >
                {{ t('auth.send_reset_link') }}
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-app-border text-center">
            <Link
                :href="route('login')"
                class="inline-flex items-center gap-1.5 text-blue-500 font-bold text-xs hover:underline"
            >
                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5" />
                    <path d="m12 19-7-7 7-7" />
                </svg>
                {{ t('auth.back_to_login') }}
            </Link>
        </div>
    </GuestLayout>
</template>
