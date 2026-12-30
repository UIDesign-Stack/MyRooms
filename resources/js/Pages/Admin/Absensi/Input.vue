<script setup>
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import SesiHeader from '@/Components/Absensi/SesiHeader.vue';
import HitungSummary from '@/Components/Absensi/HitungSummary.vue';
import SiswaTable from '@/Components/Absensi/SiswaTable.vue';
import { useInputAbsensi } from '@/Composables/useInputAbsensi';

const props = defineProps({
    mapel: Object,
    kelas: Object,
    tanggal: String,
    hariIni: String,
    sudahAda: Boolean,
    siswa: Array,
});

const {
    tanggal: tanggalDipilih, daftar, search, submitted, form,
    hitung, tampil, kurangAlasan, pesanServer,
    setStatus, semuaHadir, reset, gantiTanggal, simpan,
} = useInputAbsensi(props);
</script>

<template>
    <Head :title="`Absensi ${mapel.nama} ${kelas.nama}`" />

    <GuruLayout>
        <template #title>Absensi</template>

        <div class="space-y-5">
            <SesiHeader
                v-model="tanggalDipilih"
                :mapel="mapel"
                :kelas="kelas"
                :tanggal="tanggal"
                :hari-ini="hariIni"
                :sudah-ada="sudahAda"
                @ganti="gantiTanggal"
            />

            <p v-if="pesanServer" class="alert alert-error">{{ pesanServer }}</p>

            <HitungSummary :hitung="hitung" :total="daftar.length" />

            <section class="card">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <input v-model="search" type="text" placeholder="Cari nama atau NIS..." class="form-input sm:max-w-xs" />
                    <button type="button" class="btn btn-success" @click="semuaHadir">✓ Tandai semua hadir</button>
                </div>

                <div v-if="submitted && kurangAlasan.length" class="alert alert-error mt-4">
                    {{ kurangAlasan.length }} siswa izin/sakit belum diisi alasannya:
                    {{ kurangAlasan.map((s) => s.nama).join(', ') }}.
                </div>

                <SiswaTable v-if="daftar.length" :siswa="tampil" :submitted="submitted" @status="setStatus" />

                <div v-else class="empty-state mt-5">
                    <p class="text-sm font-semibold text-slate-600">Kelas ini belum punya siswa aktif</p>
                    <p class="subtitle">
                        Tambahkan siswa lewat menu
                        <Link :href="route('admin.siswa.index')" class="font-semibold text-indigo-600 underline">Data Siswa</Link>.
                    </p>
                </div>
            </section>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <Link :href="route('admin.absensi.index')" class="btn btn-outline">Kembali</Link>
                <button type="button" class="btn btn-outline" @click="reset">Reset</button>
                <button type="button" class="btn btn-primary" :disabled="form.processing || !daftar.length" @click="simpan">
                    Simpan Absensi
                </button>
            </div>
        </div>
    </GuruLayout>
</template>