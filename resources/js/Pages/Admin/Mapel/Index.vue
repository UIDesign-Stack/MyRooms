<script setup>
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import MapelSummary from '@/Components/Mapel/MapelSummary.vue';
import MapelFilter from '@/Components/Mapel/MapelFilter.vue';
import MapelTable from '@/Components/Mapel/MapelTable.vue';
import { useMapel } from '@/Composables/useMapel';

const props = defineProps({
    mapel: { type: Object, required: true },
    semesterList: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    ringkas: { type: Object, required: true },
});

const { semesterId, search, status, urut, balikUrut, ubahStatus, hapus } = useMapel(props.filters);
</script>

<template>
    <Head title="Mata Pelajaran" />

    <GuruLayout>
        <template #title>Mata Pelajaran</template>

        <div class="space-y-5">
            <MapelSummary :ringkas="ringkas" />

            <div class="card">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-end">
                    <MapelFilter
                        v-model:semester-id="semesterId"
                        v-model:search="search"
                        v-model:status="status"
                        :semester-list="semesterList"
                    />
                    <Link :href="route('admin.mapel.create', { semester_id: semesterId })" class="btn btn-primary lg:ml-auto">
                        + Tambah Mapel
                    </Link>
                </div>

                <MapelTable :mapel="mapel.data" :urut="urut" @urut="balikUrut" @status="ubahStatus" @hapus="hapus" />

                <Pagination :paginator="mapel" satuan="mapel" />
            </div>
        </div>
    </GuruLayout>
</template>