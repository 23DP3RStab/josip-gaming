<script setup>
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const { t } = useI18n();
const page = usePage();
const processing = ref(false);

const warnings = computed(() => page.props.auth?.unacknowledgedWarnings || []);
const activeWarning = computed(() => warnings.value[0] || null);

const acknowledge = () => {
    if (!activeWarning.value || processing.value) return;
    processing.value = true;
    router.post(
        route('warnings.acknowledge', activeWarning.value.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                processing.value = false;
            },
        },
    );
};
</script>

<template>
    <Modal :show="Boolean(activeWarning)" max-width="md" :closeable="false">
        <div v-if="activeWarning" class="bg-app-surface p-6 text-app-text space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 shrink-0 rounded-xl bg-amber-500/15 border border-amber-500/40 flex items-center justify-center text-amber-500 font-black text-lg">
                    !
                </div>
                <div>
                    <h2 class="text-lg font-black text-amber-500 uppercase tracking-tight">
                        {{ t('warnings.modal_title') }}
                    </h2>
                    <p class="text-[11px] text-app-muted">
                        {{ t('warnings.modal_subtitle') }}
                    </p>
                </div>
            </div>

            <div class="p-4 rounded-xl bg-app-bg border border-amber-500/30 text-sm text-app-text whitespace-pre-line">
                {{ activeWarning.reason }}
            </div>

            <p v-if="warnings.length > 1" class="text-[11px] text-app-muted">
                {{ t('warnings.more_pending', { count: warnings.length - 1 }) }}
            </p>

            <div class="flex justify-end pt-2">
                <PrimaryButton type="button" :disabled="processing" @click="acknowledge">
                    {{ t('warnings.acknowledge') }}
                </PrimaryButton>
            </div>
        </div>
    </Modal>
</template>
