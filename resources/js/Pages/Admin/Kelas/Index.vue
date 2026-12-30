<script setup>
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import KelasSummary from '@/Components/Kelas/KelasSummary.vue';
import KelasTable from '@/Components/Kelas/KelasTable.vue';
import { useKelas } from '@/Composables/useKelas';

const props = defineProps({
    kelas: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    ringkas: { type: Object, required: true },
});

const { search, hapus } = useKelas(props.filters);
</script>

<template>
    <Head title="Kelas" />

    <GuruLayout>
        <template #title>Kelas</template>

        <div class="space-y-5">
            <KelasSummary :ringkas="ringkas" />

            <div class="card">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <input v-model="search" type="text" placeholder="Cari nama kelas..." class="form-input sm:max-w-xs" />
                    <Link :href="route('admin.kelas.create')" class="btn btn-primary">+ Tambah Kelas</Link>
                </div>

                <KelasTable :kelas="kelas" @hapus="hapus" />

                <p class="mt-4 text-xs text-slate-400">
                    Kelas yang masih punya siswa, mapel, materi, tugas, ujian, atau absensi tidak bisa dihapus.
                </p>
            </div>
        </div>
    </GuruLayout>
</template>