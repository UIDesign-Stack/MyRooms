<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import HasilSummary from '@/Components/Ujian/HasilSummary.vue';
import HasilTable from '@/Components/Ujian/HasilTable.vue';
import LogModal from '@/Components/Ujian/LogModal.vue';
import { useHasilUjian } from '@/Composables/useHasilUjian';
import { JENIS_UJIAN } from '@/utils/ujian';

const props = defineProps({
    ujian: { type: Object, required: true },
    baris: { type: Array, default: () => [] },
    ringkas: { type: Object, required: true },
});

const FILTERS = [
    { value: 'semua', label: 'Semua' },
    { value: 'selesai', label: 'Selesai' },
    { value: 'mengerjakan', label: 'Mengerjakan' },
    { value: 'belum', label: 'Belum mulai' },
    { value: 'belum_tuntas', label: 'Belum tuntas' },
    { value: 'pelanggaran', label: 'Ada pelanggaran' },
];

const {
    filter, submitted, form, susulan, tampil, adaBisaSusulan, adaSalah, pesanServer,
    bisaSusulan, belumTuntas, tuntas, salah, simpanSusulan,
} = useHasilUjian(props);

const lihatLog = ref(null);
</script>

<template>
    <Head :title="`Hasil: ${ujian.judul}`" />

    <GuruLayout>
        <template #title>Hasil Ujian</template>

        <div class="space-y-5">
            <section class="card">
                <nav class="breadcrumb">
                    <Link :href="route('admin.ujian.index')" class="hover:text-indigo-600">Ujian</Link>
                    <span>/</span>
                    <span class="font-medium text-slate-600">Hasil</span>
                </nav>
                <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <h2 class="break-words text-xl font-bold text-slate-800">{{ ujian.judul }}</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ ujian.jenis === 'harian' ? 'Ujian Harian' : JENIS_UJIAN[ujian.jenis]?.label }} · {{ ujian.mapel }} · Kelas {{ ujian.kelas }}
                            <template v-if="ujian.komposisi === 'campuran'"> · PG {{ ujian.bobot_pg }}% · Essay {{ ujian.bobot_essay }}%</template>
                        </p>
                    </div>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <Link v-if="ringkas.menunggu > 0" :href="route('admin.ujian.koreksi', ujian.id)" class="btn bg-amber-500 text-white hover:bg-amber-600">
                            Koreksi Essay ({{ ringkas.menunggu }})
                        </Link>
                        <button type="button" disabled title="Segera tersedia" class="btn btn-outline cursor-not-allowed !text-slate-300">Ekspor Excel</button>
                    </div>
                </div>
            </section>

            <HasilSummary :ringkas="ringkas" />

            <p v-if="ringkas.tanpa_kkm > 0" class="alert border-amber-200 bg-amber-50 text-amber-800">
                {{ ringkas.tanpa_kkm }} siswa berasal dari kelas yang namanya tidak diawali X, XI, atau XII, jadi KKM-nya tidak berlaku.
                Cek nama kelas di menu Kelas.
            </p>

            <p v-if="ujian.dapat_susulan && adaBisaSusulan" class="alert alert-info">
                Siswa yang tidak mengikuti ujian dihitung nol di laporan. Kalau siswa itu mengikuti ujian pengganti (misalnya karena sakit),
                isi nilainya di kolom Nilai Akhir, lalu klik <b>Simpan Nilai Susulan</b>.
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

                <p v-if="submitted && adaSalah" class="alert alert-error mt-4">
                    Ada nilai susulan di luar rentang 0 sampai 100. Perbaiki dulu sebelum menyimpan.
                </p>
                <p v-if="pesanServer" class="alert alert-error mt-4">{{ pesanServer }}</p>

                <HasilTable
                    :siswa="tampil"
                    :ujian="ujian"
                    :susulan="susulan"
                    :submitted="submitted"
                    :bisa-susulan="bisaSusulan"
                    :belum-tuntas="belumTuntas"
                    :tuntas="tuntas"
                    :salah="salah"
                    @log="lihatLog = $event"
                />

                <div v-if="ujian.dapat_susulan && adaBisaSusulan" class="mt-5 flex flex-col sm:flex-row sm:justify-end">
                    <button type="button" class="btn btn-primary" :disabled="form.processing" @click="simpanSusulan">Simpan Nilai Susulan</button>
                </div>
            </section>
        </div>

        <LogModal v-if="lihatLog" :siswa="lihatLog" @tutup="lihatLog = null" />
    </GuruLayout>
</template>