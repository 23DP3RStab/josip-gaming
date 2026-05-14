<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link, usePage, router } from '@inertiajs/vue3';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import { computed, ref, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';

const { locale, t } = useI18n();
const page = usePage();
const gameAccounts = computed(() => page.props.auth.gameAccounts);
const availableGames = computed(() => page.props.auth.games);

const currentTheme = ref('dark');
const changeTheme = (theme) => {
    currentTheme.value = theme;
    localStorage.setItem('theme', theme);
    document.documentElement.setAttribute('data-theme', theme);
};

onMounted(() => {
    currentTheme.value = localStorage.getItem('theme') || 'dark';
});

const changeLanguage = (lang) => {
    locale.value = lang;
    localStorage.setItem('locale', lang);
};

const gameForm = useForm({ game_id: '', rank_id: '', in_game_name: '' });
const selectedGameRanks = computed(() => {
    const game = availableGames.value.find(g => g.id === gameForm.game_id);
    return game ? game.ranks : [];
});

const deleteAccount = (id) => {
    if (confirm('Remove this game profile?')) {
        router.delete(route('game-accounts.destroy', id));
    }
};

const editingId = ref(null);
const editForm = useForm({ rank_id: '', in_game_name: '' });

const startEdit = (acc) => {
    editingId.value = acc.id;
    editForm.rank_id = acc.rank_id;
    editForm.in_game_name = acc.in_game_name;
};

const submitUpdate = () => {
    editForm.patch(route('game-accounts.update', editingId.value), {
        onSuccess: () => editingId.value = null
    });
};

defineProps({ mustVerifyEmail: Boolean, status: String });
</script>

<template>
    <Head :title="t('settings.title')" />
    <AuthenticatedLayout>
        <div class="p-8 max-w-4xl mx-auto space-y-12 pb-20">

            <div class="flex justify-between items-center">
                <h1 class="text-3xl font-black text-app-text">{{ t('settings.title') }}</h1>
                <Link :href="route('dashboard')" class="px-4 py-2 bg-app-sidebar border border-app-border rounded-lg text-xs font-bold transition uppercase text-app-text">← {{ t('settings.back') }}</Link>
            </div>

            <section class="bg-app-sidebar p-6 rounded-2xl border border-app-border shadow-xl">
                <h2 class="text-lg font-bold mb-4 text-app-text">{{ t('settings.theme') }}</h2>
                <div class="flex space-x-4">
                    <button @click="changeTheme('light')" :class="['px-6 py-2 rounded-lg font-black text-[10px] uppercase transition', currentTheme === 'light' ? 'bg-blue-600 text-white shadow-lg' : 'bg-app-bg text-app-text opacity-50']">
                        {{ t('settings.theme_light') }}
                    </button>
                    <button @click="changeTheme('dark')" :class="['px-6 py-2 rounded-lg font-black text-[10px] uppercase transition', currentTheme === 'dark' ? 'bg-blue-600 text-white shadow-lg' : 'bg-app-bg text-app-text opacity-50']">
                        {{ t('settings.theme_dark') }}
                    </button>
                </div>
            </section>

            <section class="bg-app-sidebar p-6 rounded-2xl border border-app-border shadow-xl">
                <h2 class="text-lg font-bold mb-4 text-app-text">{{ t('settings.language') }}</h2>
                <div class="flex space-x-4">
                    <button @click="changeLanguage('en')" :class="['px-6 py-2 rounded-lg font-black text-[10px] uppercase transition', locale === 'en' ? 'bg-blue-600 text-white shadow-lg' : 'bg-app-bg text-app-text opacity-50']">ENGLISH</button>
                    <button @click="changeLanguage('lv')" :class="['px-6 py-2 rounded-lg font-black text-[10px] uppercase transition', locale === 'lv' ? 'bg-blue-600 text-white shadow-lg' : 'bg-app-bg text-app-text opacity-50']">LATVIEŠU</button>
                </div>
            </section>

            <section class="bg-app-sidebar p-6 rounded-2xl border border-app-border shadow-xl">
                <h2 class="text-lg font-bold mb-6 text-app-text">{{ t('settings.identities') }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
                    <div v-for="acc in gameAccounts" :key="acc.id" class="p-4 bg-app-bg rounded-xl border border-app-border relative group">
                        <div v-if="editingId !== acc.id">
                            <p class="text-[10px] text-blue-500 font-black uppercase">{{ acc.game.name }}</p>
                            <p class="text-lg font-bold text-app-text">{{ acc.in_game_name }}</p>
                            <p class="text-xs text-gray-500">{{ t('common.rank_label') }} {{ acc.rank.name }}</p>
                            <div class="absolute top-2 right-2 flex space-x-2 opacity-0 group-hover:opacity-100 transition">
                                <button @click="startEdit(acc)" class="text-xs text-gray-400 hover:text-app-text">{{ t('common.edit') }}</button>
                                <button @click="deleteAccount(acc.id)" class="text-xs text-red-500 hover:text-red-400">{{ t('common.delete') }}</button>
                            </div>
                        </div>
                        <div v-else class="space-y-2">
                            <input v-model="editForm.in_game_name" class="w-full bg-app-sidebar border-none rounded text-xs text-app-text" />
                            <select v-model="editForm.rank_id" class="w-full bg-app-sidebar border-none rounded text-xs text-app-text">
                                <option v-for="rank in acc.game.ranks" :key="rank.id" :value="rank.id">{{ rank.name }}</option>
                            </select>
                            <div class="flex space-x-2">
                                <button @click="submitUpdate" class="text-xs text-green-500 font-bold">{{ t('common.save_caps') }}</button>
                                <button @click="editingId = null" class="text-xs text-gray-500">{{ t('common.cancel_caps') }}</button>
                            </div>
                        </div>
                    </div>
                </div>
                <p class="text-xs text-gray-500 mb-4 font-bold uppercase tracking-widest">{{ t('settings.add_account') }}</p>
                <form @submit.prevent="gameForm.post(route('game-accounts.store'), { onSuccess: () => gameForm.reset() })"
                      class="grid grid-cols-1 md:grid-cols-4 gap-3 bg-app-bg p-4 rounded-xl border border-app-border">
                    <select v-model="gameForm.game_id" class="bg-app-sidebar border-none rounded-lg text-xs text-app-text">
                        <option value="" disabled>{{ t('common.game') }}</option>
                        <option v-for="game in availableGames" :key="game.id" :value="game.id">{{ game.name }}</option>
                    </select>
                    <select v-model="gameForm.rank_id" :disabled="!gameForm.game_id" class="bg-app-sidebar border-none rounded-lg text-xs text-app-text">
                        <option value="" disabled>{{ t('common.rank') }}</option>
                        <option v-for="rank in selectedGameRanks" :key="rank.id" :value="rank.id">{{ rank.name }}</option>
                    </select>
                    <input v-model="gameForm.in_game_name" placeholder="IGN" class="bg-app-sidebar border-none rounded-lg text-xs text-app-text" />
                    <button class="bg-blue-600 py-2 rounded-lg font-bold text-xs text-white uppercase">{{ t('common.add') }}</button>
                </form>
            </section>

            <div class="p-6 bg-app-sidebar border border-app-border rounded-2xl shadow-xl"><UpdateProfileInformationForm :must-verify-email="mustVerifyEmail" :status="status" /></div>
            <div class="p-6 bg-app-sidebar border border-app-border rounded-2xl shadow-xl"><UpdatePasswordForm /></div>
            <div class="p-6 bg-red-900/10 border border-red-900/30 shadow sm:rounded-2xl">
                <div class="flex justify-between items-center">
                    <div>
                        <h3 class="text-red-500 font-bold">{{ t('settings.logout') }}</h3>
                        <p class="text-xs text-gray-500">{{ t('settings.logout_desc') }}</p>
                    </div>
                    <Link :href="route('logout')" method="post" as="button" class="bg-red-600 px-6 py-2 rounded-xl font-bold text-white text-xs hover:bg-red-700 transition uppercase">{{ t('settings.logout') }}</Link>
                </div>
                <div class="mt-8 pt-8 border-t border-red-900/20"><DeleteUserForm class="max-w-xl" /></div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
