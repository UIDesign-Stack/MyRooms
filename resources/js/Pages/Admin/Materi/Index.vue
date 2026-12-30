<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import MateriSummary from '@/Components/Materi/MateriSummary.vue';
import MateriFilter from '@/Components/Materi/MateriFilter.vue';
import MateriTable from '@/Components/Materi/MateriTable.vue';
import MateriPreview from '@/Components/Materi/MateriPreview.vue';
import { useMateri } from '@/Composables/useMateri';

const props = defineProps({
    materi: { type: Object, required: true },
    semesterList: { type: Array, default: () => [] },
    mapelList: { type: Array, default: () => [] },
    kelasList: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    ringkas: { type: Object, required: true },
});

const { semesterId, mapelId, kelasId, jenis, search, ubahTerbit, hapus } = useMateri(props.filters);
const lihat = ref(null);
</script>

<template>
    <Head title="Materi" />

    <GuruLayout>
        <template #title>Materi</template>

        <div class="space-y-5">
            <MateriSummary :ringkas="ringkas" />

            <div class="card">
                <MateriFilter
                    v-model:semester-id="semesterId"
                    v-model:mapel-id="mapelId"
                    v-model:kelas-id="kelasId"
                    v-model:jenis="jenis"
                    v-model:search="search"
                    :semester-list="semesterList"
                    :mapel-list="mapelList"
                    :kelas-list="kelasList"
                />

                <div class="mt-4 flex flex-col sm:flex-row sm:justify-end">
                    <Link :href="route('admin.materi.create', { semester_id: semesterId })" class="btn btn-primary">+ Tambah Materi</Link>
                </div>

                <MateriTable :materi="materi.data" @lihat="lihat = $event" @terbit="ubahTerbit" @hapus="hapus" />
                <Pagination :paginator="materi" satuan="materi" />
            </div>
        </div>

        <MateriPreview v-if="lihat" :materi="lihat" @tutup="lihat = null" />
    </GuruLayout>
</template>