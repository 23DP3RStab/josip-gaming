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

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full py-3.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-black uppercase text-xs tracking-widest transition shadow-lg disabled:opacity-50"
            >
                {{ t('auth.send_reset_link') }}
            </button>
        </form>

        <div class="mt-8 pt-6 border-t border-app-border text-center">
            <Link
                :href="route('login')"
                class="text-blue-500 font-black uppercase text-xs hover:underline"
            >
                ← {{ t('auth.back_to_login') }}
            </Link>
        </div>
    </GuestLayout>
</template>
