<script setup>
import { Head } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import SiswaSummary from '@/Components/Siswa/SiswaSummary.vue';
import SiswaToolbar from '@/Components/Siswa/SiswaToolbar.vue';
import SiswaTable from '@/Components/Siswa/SiswaTable.vue';
import { useSiswa } from '@/Composables/useSiswa';

const props = defineProps({
    siswa: { type: Object, required: true },
    kelas: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    ringkas: { type: Object, required: true },
});

const { search, kelasId, status, mengimpor, galatImpor, impor, undang, ubahStatus, hapus } = useSiswa(props.filters);
</script>

<template>
    <Head title="Data Siswa" />

    <GuruLayout>
        <template #title>Data Siswa</template>

        <div class="space-y-5">
            <SiswaSummary :ringkas="ringkas" />

            <div class="card">
                <SiswaToolbar
                    v-model:search="search"
                    v-model:kelas-id="kelasId"
                    v-model:status="status"
                    :kelas="kelas"
                    :mengimpor="mengimpor"
                    @impor="impor"
                />

                <p v-if="galatImpor" role="alert" class="alert alert-error mt-4 whitespace-pre-line">{{ galatImpor }}</p>

                <SiswaTable :siswa="siswa.data" @undang="undang" @status="ubahStatus" @hapus="hapus" />
                <Pagination :paginator="siswa" satuan="siswa" />
            </div>
        </div>
    </GuruLayout>
</template>