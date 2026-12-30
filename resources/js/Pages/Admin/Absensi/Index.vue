<script setup>
import { Head } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import AbsensiSummary from '@/Components/Absensi/AbsensiSummary.vue';
import AbsensiFilter from '@/Components/Absensi/AbsensiFilter.vue';
import AbsensiTable from '@/Components/Absensi/AbsensiTable.vue';
import { useAbsensi } from '@/Composables/useAbsensi';

const props = defineProps({
    baris: { type: Array, default: () => [] },
    semesterList: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    ringkas: { type: Object, required: true },
});

const { semesterId, search, status } = useAbsensi(props.filters);

const tanggalHariIni = new Date().toLocaleDateString('id-ID', {
    weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
});
</script>

<template>
    <Head title="Absensi" />

    <GuruLayout>
        <template #title>Absensi</template>

        <div class="space-y-5">
            <AbsensiSummary :ringkas="ringkas" />

            <div class="card">
                <div class="flex flex-col items-start gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="section-title">Kelas yang Diajar</h2>
                        <p class="subtitle">Klik "Absen" pada kelas untuk mulai mengisi kehadiran</p>
                    </div>
                    <span class="tag bg-indigo-50 text-indigo-700">{{ tanggalHariIni }}</span>
                </div>

                <AbsensiFilter
                    v-model:semester-id="semesterId"
                    v-model:search="search"
                    v-model:status="status"
                    :semester-list="semesterList"
                />
                <AbsensiTable :baris="baris" />
            </div>
        </div>
    </GuruLayout>
</template>