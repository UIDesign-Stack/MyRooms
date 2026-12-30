<script setup>
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import TugasSummary from '@/Components/Tugas/TugasSummary.vue';
import TugasFilter from '@/Components/Tugas/TugasFilter.vue';
import TugasTable from '@/Components/Tugas/TugasTable.vue';
import { useTugas } from '@/Composables/useTugas';

const props = defineProps({
    tugas: { type: Object, required: true },
    semesterList: { type: Array, default: () => [] },
    mapelList: { type: Array, default: () => [] },
    kelasList: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    ringkas: { type: Object, required: true },
});

const { semesterId, mapelId, kelasId, status, search, hapus } = useTugas(props.filters);
</script>

<template>
    <Head title="Tugas" />

    <GuruLayout>
        <template #title>Tugas</template>

        <div class="space-y-5">
            <TugasSummary :ringkas="ringkas" />

            <div class="card">
                <TugasFilter
                    v-model:semester-id="semesterId"
                    v-model:mapel-id="mapelId"
                    v-model:kelas-id="kelasId"
                    v-model:status="status"
                    v-model:search="search"
                    :semester-list="semesterList"
                    :mapel-list="mapelList"
                    :kelas-list="kelasList"
                />

                <div class="mt-4 flex flex-col sm:flex-row sm:justify-end">
                    <Link :href="route('admin.tugas.create', { semester_id: semesterId })" class="btn btn-primary">+ Tambah Tugas</Link>
                </div>

                <TugasTable :tugas="tugas.data" @hapus="hapus" />
                <Pagination :paginator="tugas" satuan="tugas" />
            </div>
        </div>
    </GuruLayout>
</template>