<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import NilaiSummary from '@/Components/Tugas/NilaiSummary.vue';
import NilaiTable from '@/Components/Tugas/NilaiTable.vue';
import JawabanModal from '@/Components/Tugas/JawabanModal.vue';
import { useNilaiTugas } from '@/Composables/useNilaiTugas';
import { formatWaktu } from '@/utils/tugas';

const props = defineProps({
    tugas: { type: Object, required: true },
    baris: { type: Array, default: () => [] },
});

const FILTERS = [
    { value: 'semua', label: 'Semua' },
    { value: 'perlu', label: 'Perlu dinilai' },
    { value: 'terlambat', label: 'Terlambat' },
    { value: 'belum', label: 'Belum kumpul' },
    { value: 'belum_tuntas', label: 'Belum tuntas' },
];

const { isian, filter, submitted, form, tampil, ringkas, adaSalah, pesanServer, salah, tuntas, belumTuntas, simpan } =
    useNilaiTugas(props);

const lihatJawaban = ref(null);
const batas = computed(() => formatWaktu(props.tugas.batas, { year: 'numeric' }));
</script>

<template>
    <Head :title="`Nilai: ${tugas.judul}`" />

    <GuruLayout>
        <template #title>Penilaian Tugas</template>

        <div class="space-y-5">
            <section class="card">
                <nav class="breadcrumb">
                    <Link :href="route('admin.tugas.index')" class="hover:text-indigo-600">Tugas</Link>
                    <span>/</span>
                    <span class="font-medium text-slate-600">Penilaian</span>
                </nav>
                <h2 class="mt-3 break-words text-xl font-bold text-slate-800">{{ tugas.judul }}</h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ tugas.mapel }} · Kelas {{ tugas.kelas }} · Batas {{ batas }} · Nilai maksimal {{ tugas.nilai_maks }}
                </p>
            </section>

            <NilaiSummary :ringkas="ringkas" />

            <p v-if="ringkas.tanpaKkm > 0" class="alert border-amber-200 bg-amber-50 text-amber-800">
                {{ ringkas.tanpaKkm }} siswa berasal dari kelas yang namanya tidak diawali X, XI, atau XII, jadi KKM-nya tidak berlaku.
                Cek nama kelas di menu Kelas.
            </p>

            <section class="card">
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="f in FILTERS"
                        :key="f.value"
                        type="button"
                        class="choice !px-3.5 !py-2 !text-xs"
                        :class="{ 'choice-active': filter === f.value }"
                        :aria-pressed="filter === f.value"
                        @click="filter = f.value"
                    >{{ f.label }}</button>
                </div>

                <p class="subtitle mt-3">
                    Siswa yang mengumpulkan di luar aplikasi (misalnya di kertas) tetap bisa dinilai: cukup isi nilainya.
                    Nilai dibandingkan dengan KKM setelah disetarakan ke skala 0-100.
                </p>

                <p v-if="submitted && adaSalah" class="alert alert-error mt-4">
                    Ada nilai di luar rentang 0 sampai {{ tugas.nilai_maks }}. Perbaiki dulu sebelum menyimpan.
                </p>
                <p v-if="pesanServer" class="alert alert-error mt-4">{{ pesanServer }}</p>

                <NilaiTable
                    :siswa="tampil"
                    :isian="isian"
                    :nilai-maks="tugas.nilai_maks"
                    :submitted="submitted"
                    :salah="salah"
                    :tuntas="tuntas"
                    :belum-tuntas="belumTuntas"
                    @jawaban="lihatJawaban = $event"
                />
            </section>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Link :href="route('admin.tugas.index')" class="btn btn-outline">Kembali</Link>
                <button type="button" class="btn btn-primary" :disabled="form.processing || !baris.length" @click="simpan">Simpan Nilai</button>
            </div>
        </div>

        <JawabanModal v-if="lihatJawaban" :siswa="lihatJawaban" :judul="tugas.judul" @tutup="lihatJawaban = null" />
    </GuruLayout>
</template>