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
                <label class="text-[10px] text-app-muted uppercase font-black ml-1">
                    {{ t('auth.name') }}
                </label>
                <input
                    v-model="form.name"
                    type="text"
                    class="w-full bg-app-bg border border-app-border rounded-xl mt-1 text-app-text text-sm"
                    required
                    autofocus
                    autocomplete="name"
                />
                <p v-if="form.errors.name" class="text-red-500 text-[11px] font-bold mt-1">
                    {{ form.errors.name }}
                </p>
            </div>

            <div>
                <label class="text-[10px] text-app-muted uppercase font-black ml-1">
                    {{ t('auth.email') }}
                </label>
                <input
                    v-model="form.email"
                    type="email"
                    class="w-full bg-app-bg border border-app-border rounded-xl mt-1 text-app-text text-sm"
                    required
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
                    autocomplete="new-password"
                />

                <div class="mt-3 space-y-1 px-1">
                    <div
                        v-for="(req, index) in requirements"
                        :key="index"
                        class="flex items-center space-x-2"
                    >
                        <div
                            :class="[
                                'w-1.5 h-1.5 rounded-full transition-colors',
                                req.met ? 'bg-green-500 shadow-[0_0_8px_rgba(34,197,94,0.6)]' : 'bg-app-border',
                            ]"
                        />
                        <span
                            :class="[
                                'text-[10px] font-bold uppercase transition-colors',
                                req.met ? 'text-app-text' : 'text-app-muted',
                            ]"
                        >
                            {{ req.label }}
                        </span>
                    </div>
                </div>

                <p v-if="form.errors.password" class="text-red-500 text-[11px] font-bold mt-2">
                    {{ form.errors.password }}
                </p>
            </div>

            <div>
                <label class="text-[10px] text-app-muted uppercase font-black ml-1">
                    {{ t('auth.confirm_password') }}
                </label>
                <input
                    v-model="form.password_confirmation"
                    type="password"
                    class="w-full bg-app-bg border border-app-border rounded-xl mt-1 text-app-text text-sm"
                    required
                    autocomplete="new-password"
                />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full py-4 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-black uppercase text-sm tracking-widest transition shadow-lg mt-4 disabled:opacity-50"
            >
                {{ t('auth.register') }}
            </button>
        </form>

        <div class="mt-8 pt-6 border-t border-app-border text-center">
            <p class="text-xs text-app-muted font-bold uppercase">
                {{ t('auth.already_registered') }}
            </p>
            <Link
                :href="route('login')"
                class="text-blue-500 font-black uppercase text-xs hover:underline mt-1 inline-block"
            >
                {{ t('auth.login') }}
            </Link>
        </div>
    </GuestLayout>
</template>
