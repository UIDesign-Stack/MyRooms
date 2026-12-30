<script setup>
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import UjianTabs from '@/Components/UjianTabs.vue';
import Pagination from '@/Components/Pagination.vue';
import UjianSummary from '@/Components/Ujian/UjianSummary.vue';
import UjianFilter from '@/Components/Ujian/UjianFilter.vue';
import UjianTable from '@/Components/Ujian/UjianTable.vue';
import { useUjian } from '@/Composables/useUjian';

const props = defineProps({
    ujian: { type: Object, required: true },
    semesterList: { type: Array, default: () => [] },
    mapelList: { type: Array, default: () => [] },
    kelasList: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    ringkas: { type: Object, required: true },
});

const { semesterId, mapelId, kelasId, status, search, hapus } = useUjian(props.filters);
</script>

<template>
    <Head title="Ujian" />

    <GuruLayout>
        <template #title>Ujian</template>

        <UjianTabs aktif="daftar" />

        <div class="space-y-5">
            <UjianSummary :ringkas="ringkas" />

            <div class="card">
                <UjianFilter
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
                    <Link :href="route('admin.ujian.create', { semester_id: semesterId })" class="btn btn-primary">+ Buat Ujian</Link>
                </div>

                <UjianTable :ujian="ujian.data" @hapus="hapus" />
                <Pagination :paginator="ujian" satuan="ujian" />
            </div>
        </div>
    </GuruLayout>
</template>