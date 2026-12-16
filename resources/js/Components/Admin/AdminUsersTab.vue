<script setup>
import { ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useDebounceFn } from '@/Composables/useDebounce';
import BanUserModal from '@/Components/Modals/BanUserModal.vue';
import ReputationBadge from '@/Components/ReputationBadge.vue';

const { t } = useI18n();
const page = usePage();

const props = defineProps({
    users: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const emit = defineEmits(['filter-change', 'sort-change']);

const search = ref(props.filters.search || '');
const banTarget = ref(null);
const currentUserId = page.props.auth.user.id;

const { debounced: emitSearch } = useDebounceFn((value) => {
    emit('filter-change', { search: value });
}, 300);

watch(search, (val) => emitSearch(val));

const sortIndicator = (field) => {
    if (props.filters.sort_by !== field) return '↕';
    return props.filters.sort_dir === 'asc' ? '↑' : '↓';
};

const toggleRole = (userId) => {
    router.patch(route('admin.user.role', userId), {}, { preserveScroll: true });
};

const unban = (userId) => {
    router.post(route('admin.user.unban', userId), {}, { preserveScroll: true });
};

const unmute = (userId) => {
    router.post(route('admin.user.unmute', userId), {}, { preserveScroll: true });
};

const liftReportBan = (userId) => {
    router.post(route('admin.user.report-unban', userId), {}, { preserveScroll: true });
};

const formatPageLabel = (label) => {
    if (label.includes('Previous')) return t('common.previous');
    if (label.includes('Next')) return t('common.next');
    return label;
};
</script>

<template>
    <div class="space-y-4">
        <input
            v-model="search"
            type="text"
            :placeholder="t('common.search')"
            class="w-full max-w-md bg-app-surface border border-app-border rounded-xl text-sm text-app-text placeholder:text-app-muted"
        />

        <div class="bg-app-surface rounded-2xl border border-app-border overflow-hidden shadow-lg">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-app-bg/60 text-[10px] text-app-muted uppercase font-black">
                        <tr>
                            <th
                                class="p-4 cursor-pointer hover:text-app-text select-none"
                                @click="emit('sort-change', 'name')"
                            >
                                {{ t('admin.users.user_col') }}
                                <span class="ml-1">{{ sortIndicator('name') }}</span>
                            </th>
                            <th class="p-4">{{ t('admin.users.role_col') }}</th>
                            <th
                                class="p-4 cursor-pointer hover:text-app-text select-none"
                                @click="emit('sort-change', 'reputation_score')"
                            >
                                {{ t('reputation.label') }}
                                <span class="ml-1">{{ sortIndicator('reputation_score') }}</span>
                            </th>
                            <th class="p-4">{{ t('admin.users.status_col') }}</th>
                            <th
                                class="p-4 cursor-pointer hover:text-app-text select-none"
                                @click="emit('sort-change', 'created_at')"
                            >
                                {{ t('admin.users.joined_col') }}
                                <span class="ml-1">{{ sortIndicator('created_at') }}</span>
                            </th>
                            <th class="p-4 text-right">{{ t('common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-app-border text-sm">
                        <tr v-if="!users.data?.length">
                            <td colspan="6" class="p-8 text-center text-app-muted italic">
                                {{ t('admin.users.no_users') }}
                            </td>
                        </tr>
                        <tr
                            v-for="user in users.data"
                            :key="user.id"
                            class="hover:bg-app-bg/40 transition"
                        >
                            <td class="p-4">
                                <Link
                                    :href="route('admin.users.show', user.id)"
                                    class="font-bold hover:underline"
                                    :class="user.is_banned ? 'line-through text-red-500' : 'text-app-text hover:text-blue-500'"
                                >
                                    {{ user.name }}
                                </Link>
                                <p class="text-[11px] text-app-muted">{{ user.email }}</p>
                            </td>
                            <td
                                class="p-4 text-[10px] font-black uppercase"
                                :class="user.role === 'admin' ? 'text-blue-500' : 'text-app-muted'"
                            >
                                {{ user.role }}
                            </td>
                            <td class="p-4">
                                <ReputationBadge
                                    :score="user.reputation_score ?? 50"
                                    :tier="user.reputation_tier"
                                    size="sm"
                                    show-label
                                />
                            </td>
                            <td class="p-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span
                                        v-if="user.is_banned"
                                        class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-red-500/15 text-red-500"
                                    >
                                        {{
                                            user.is_permanently_banned
                                                ? t('admin.users.perm_banned')
                                                : t('admin.users.banned')
                                        }}
                                    </span>
                                    <span
                                        v-else-if="user.is_muted"
                                        class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-orange-500/15 text-orange-400"
                                    >
                                        {{ t('admin.users.muted') }}
                                    </span>
                                    <span
                                        v-else
                                        class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-500"
                                    >
                                        {{ t('admin.users.active') }}
                                    </span>

                                    <span
                                        v-if="user.is_report_banned"
                                        class="text-[10px] font-black uppercase px-2 py-0.5 rounded-full bg-rose-500/15 text-rose-400"
                                    >
                                        {{ t('reputation.report_banned_badge') }}
                                    </span>

                                    <span
                                        v-if="user.warnings_count > 0"
                                        class="text-[10px] font-black px-1.5 py-0.5 rounded-full bg-amber-500/15 text-amber-500"
                                        :title="t('admin.users.warnings_title', { count: user.warnings_count })"
                                    >
                                        ⚠ {{ user.warnings_count }}
                                    </span>
                                </div>
                            </td>
                            <td class="p-4 text-app-muted">
                                {{ new Date(user.created_at).toLocaleDateString() }}
                            </td>
                            <td class="p-4 text-right space-x-3">
                                <Link
                                    :href="route('admin.users.show', user.id)"
                                    class="text-[10px] text-blue-500 hover:text-blue-400 underline uppercase font-bold"
                                >
                                    {{ t('admin.users.history') }}
                                </Link>
                                <button
                                    v-if="user.id !== currentUserId"
                                    type="button"
                                    class="text-[10px] text-app-muted hover:text-app-text underline uppercase font-bold"
                                    @click="toggleRole(user.id)"
                                >
                                    {{ t('admin.users.role') }}
                                </button>
                                <button
                                    v-if="user.is_report_banned"
                                    type="button"
                                    class="text-[10px] text-rose-400 hover:text-rose-300 underline uppercase font-bold"
                                    @click="liftReportBan(user.id)"
                                >
                                    {{ t('reputation.lift_report_ban_short') }}
                                </button>
                                <button
                                    v-if="user.is_muted"
                                    type="button"
                                    class="text-[10px] text-orange-400 hover:text-orange-300 underline uppercase font-bold"
                                    @click="unmute(user.id)"
                                >
                                    {{ t('admin.users.unmute') }}
                                </button>
                                <button
                                    v-if="!user.is_banned && user.id !== currentUserId"
                                    type="button"
                                    class="text-[10px] text-red-500 hover:text-red-400 underline uppercase font-bold"
                                    @click="banTarget = user"
                                >
                                    {{ t('admin.users.ban') }}
                                </button>
                                <button
                                    v-else-if="user.is_banned"
                                    type="button"
                                    class="text-[10px] text-emerald-500 hover:text-emerald-400 underline uppercase font-bold"
                                    @click="unban(user.id)"
                                >
                                    {{ t('admin.users.unban') }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div
            v-if="users.links && users.links.length > 3"
            class="flex flex-wrap items-center justify-end gap-1.5 pt-2"
        >
            <template v-for="(link, idx) in users.links" :key="idx">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-state
                    preserve-scroll
                    :class="[
                        'px-3 py-1.5 rounded-lg text-xs font-bold border transition',
                        link.active
                            ? 'bg-blue-600 text-white border-blue-600'
                            : 'bg-app-surface text-app-muted border-app-border hover:text-app-text',
                    ]"
                >
                    {{ formatPageLabel(link.label) }}
                </Link>
                <span
                    v-else
                    class="px-3 py-1.5 rounded-lg text-xs font-bold text-app-muted/50 border border-app-border/50"
                >
                    {{ formatPageLabel(link.label) }}
                </span>
            </template>
        </div>

        <BanUserModal :show="Boolean(banTarget)" :user="banTarget" @close="banTarget = null" />
    </div>
</template>
