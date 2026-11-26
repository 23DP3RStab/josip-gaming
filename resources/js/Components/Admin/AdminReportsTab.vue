<script setup>
import { ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    reports: { type: Array, default: () => [] },
    filters: { type: Object, required: true },
});

const emit = defineEmits(['filter-change']);

const statusFilter = ref(props.filters.report_status || '');

watch(statusFilter, (val) => {
    emit('filter-change', { report_status: val });
});

const resolveReport = (id) => {
    router.patch(route('admin.reports.resolve', id), {}, { preserveScroll: true });
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex gap-4">
            <select
                v-model="statusFilter"
                class="bg-app-surface border border-app-border rounded-lg text-xs uppercase font-bold text-app-text"
            >
                <option value="">{{ t('admin.filters.status_all') }}</option>
                <option value="pending">{{ t('admin.filters.status_pending') }}</option>
                <option value="resolved">{{ t('admin.filters.status_resolved') }}</option>
            </select>
        </div>

        <div
            v-for="report in reports"
            :key="report.id"
            :class="[
                'p-4 rounded-xl border flex justify-between items-start gap-4 transition',
                report.status === 'resolved'
                    ? 'bg-app-surface/60 border-app-border opacity-60'
                    : 'bg-app-surface border-red-500/30',
            ]"
        >
            <div class="space-y-1">
                <p class="text-xs font-black text-red-500 uppercase tracking-tighter">{{ report.reason }}</p>
                <p v-if="report.details" class="text-xs text-app-muted">{{ report.details }}</p>
                <p class="text-app-text text-sm">
                    <b>{{ t('admin.reports.target') }}</b> {{ report.reported?.name }}
                </p>
                <p class="text-app-muted text-[11px]">
                    {{ t('admin.reports.reported_by') }} {{ report.reporter?.name }} | {{ report.status.toUpperCase() }}
                </p>
            </div>

            <button
                v-if="report.status === 'pending'"
                type="button"
                class="shrink-0 bg-blue-600 text-white px-3 py-1.5 rounded-lg text-[10px] font-black uppercase hover:bg-blue-500 transition"
                @click="resolveReport(report.id)"
            >
                {{ t('admin.reports.resolve') }}
            </button>
        </div>

        <p v-if="reports.length === 0" class="text-center text-app-muted italic py-10">
            {{ t('admin.reports.no_reports') }}
        </p>
    </div>
</template>
