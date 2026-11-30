<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import GuestLayout from '@/Layouts/GuestLayout.vue';

const { t } = useI18n();

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const requirements = computed(() => [
    { label: t('auth.password_requirements.length'), met: form.password.length >= 8 },
    { label: t('auth.password_requirements.mixed'), met: /[a-z]/.test(form.password) && /[A-Z]/.test(form.password) },
    { label: t('auth.password_requirements.number'), met: /[0-9]/.test(form.password) },
    { label: t('auth.password_requirements.symbol'), met: /[^A-Za-z0-9]/.test(form.password) },
]);

const submit = () =>
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
</script>

<template>
    <Head :title="t('auth.register')" />

    <GuestLayout :title="t('auth.register')">
        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label class="block text-xs font-semibold text-app-muted mb-1">
                    {{ t('auth.name') }}
                </label>
                <input
                    v-model="form.name"
                    type="text"
                    class="w-full bg-app-bg border border-app-border rounded-xl text-app-text text-sm focus:border-blue-500 focus:ring-blue-500"
                    required
                    autofocus
                    autocomplete="name"
                />
                <p v-if="form.errors.name" class="text-red-500 text-xs font-medium mt-1">
                    {{ form.errors.name }}
                </p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-app-muted mb-1">
                    {{ t('auth.email') }}
                </label>
                <input
                    v-model="form.email"
                    type="email"
                    class="w-full bg-app-bg border border-app-border rounded-xl text-app-text text-sm focus:border-blue-500 focus:ring-blue-500"
                    required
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

                <div class="mt-2.5 grid grid-cols-1 gap-1 px-1">
                    <div
                        v-for="(req, index) in requirements"
                        :key="index"
                        class="flex items-center gap-2"
                    >
                        <span
                            :class="[
                                'w-1.5 h-1.5 rounded-full transition-colors',
                                req.met ? 'bg-emerald-500 shadow-[0_0_6px_rgba(16,185,129,0.7)]' : 'bg-app-border',
                            ]"
                        />
                        <span
                            :class="[
                                'text-[11px] font-medium transition-colors',
                                req.met ? 'text-app-text' : 'text-app-muted',
                            ]"
                        >
                            {{ req.label }}
                        </span>
                    </div>
                </div>

                <p v-if="form.errors.password" class="text-red-500 text-xs font-medium mt-1.5">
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
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-bold uppercase text-xs tracking-wider transition shadow-lg shadow-blue-600/20 mt-2 disabled:opacity-50"
            >
                {{ t('auth.register') }}
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-app-border text-center text-xs text-app-muted">
            <span>{{ t('auth.already_registered') }}</span>
            <Link
                :href="route('login')"
                class="ml-1.5 text-blue-500 font-bold hover:underline"
            >
                {{ t('auth.login') }}
            </Link>
        </div>
    </GuestLayout>
</template>
