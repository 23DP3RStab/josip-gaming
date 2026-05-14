<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: { type: Boolean },
    status: { type: String },
});

const user = usePage().props.auth.user;
const form = useForm({ name: user.name, email: user.email });
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-medium text-app-text">Profile Information</h2>
            <p class="mt-1 text-sm text-gray-500">Update your account's profile information and email address.</p>
        </header>

        <form @submit.prevent="form.patch(route('profile.update'))" class="mt-6 space-y-6">
            <div>
                <InputLabel for="name" value="Name" class="text-app-text opacity-70" />
                <TextInput id="name" type="text" class="mt-1 block w-full bg-app-bg border-app-border text-app-text" v-model="form.name" required autofocus autocomplete="name" />
                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="Email" class="text-app-text opacity-70" />
                <TextInput id="email" type="email" class="mt-1 block w-full bg-app-bg border-app-border text-app-text" v-model="form.email" required autocomplete="username" />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="mt-2 text-sm text-app-text">
                    Your email address is unverified.
                    <Link :href="route('verification.send')" method="post" as="button" class="rounded-md text-sm text-blue-500 underline hover:text-blue-400">Click here to re-send the verification email.</Link>
                </p>
                <div v-show="status === 'verification-link-sent'" class="mt-2 text-sm font-medium text-green-500">A new verification link has been sent to your email address.</div>
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">Save</PrimaryButton>
                <Transition enter-active-class="transition ease-in-out" enter-from-class="opacity-0" leave-active-class="transition ease-in-out" leave-to-class="opacity-0">
                    <p v-if="form.recentlySuccessful" class="text-sm text-gray-500">Saved.</p>
                </Transition>
            </div>
        </form>
    </section>
</template>
