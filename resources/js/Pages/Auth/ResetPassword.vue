<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import GuestLayout from '@/Layouts/GuestLayout.vue';

const { t } = useI18n();

const props = defineProps({
    email: { type: String, required: true },
    token: { type: String, required: true },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head :title="t('auth.reset_password')" />

    <GuestLayout :title="t('auth.reset_password')">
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
                    autocomplete="new-password"
                />
                <p v-if="form.errors.password" class="text-red-500 text-xs font-medium mt-1">
                    {{ form.errors.password }}
                </p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-app-muted mb-1">
                    {{ t('auth.confirm_password') }}
                </label>
                <input
                    v-model="form.password_confirmation"
                    type="password"
                    class="w-full bg-app-bg border border-app-border rounded-xl text-app-text text-sm focus:border-blue-500 focus:ring-blue-500"
                    required
                    autocomplete="new-password"
                />
                <p
                    v-if="form.errors.password_confirmation"
                    class="text-red-500 text-xs font-medium mt-1"
                >
                    {{ form.errors.password_confirmation }}
                </p>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-bold uppercase text-xs tracking-wider transition shadow-lg shadow-blue-600/20 mt-2 disabled:opacity-50"
            >
                {{ t('auth.reset_password') }}
            </button>
        </form>
    </GuestLayout>
</template>
