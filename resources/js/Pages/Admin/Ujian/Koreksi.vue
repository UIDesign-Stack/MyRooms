<script setup>
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import SoalInfo from '@/Components/Ujian/SoalInfo.vue';
import JawabanCard from '@/Components/Ujian/JawabanCard.vue';
import { useKoreksi } from '@/Composables/useKoreksi';

const props = defineProps({
    ujian: { type: Object, required: true },
    soalList: { type: Array, default: () => [] },
    siswa: { type: Array, default: () => [] },
});

const {
    nilai, aktif, soal, submitted, form, rata, adaSalah, jumlahDiubah, pesanServer,
    entri, diubah, salah, pakaiSaran, pakaiSemuaSaran, simpan,
} = useKoreksi(props);
</script>

<template>
    <Head :title="`Koreksi: ${ujian.judul}`" />

    <GuruLayout>
        <template #title>Koreksi Essay</template>

        <div class="space-y-5">
            <section class="card">
                <nav class="breadcrumb">
                    <Link :href="route('admin.ujian.index')" class="hover:text-indigo-600">Ujian</Link>
                    <span>/</span>
                    <Link :href="route('admin.ujian.hasil', ujian.id)" class="hover:text-indigo-600">Hasil</Link>
                    <span>/</span>
                    <span class="font-medium text-slate-600">Koreksi Essay</span>
                </nav>
                <h2 class="mt-3 break-words text-xl font-bold text-slate-800">{{ ujian.judul }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ ujian.mapel }} · Kelas {{ ujian.kelas }}</p>

                <div class="alert mt-4 flex flex-col gap-2 border-indigo-100 bg-indigo-50 text-indigo-800 sm:flex-row sm:items-center sm:justify-between">
                    <span>Nilai sudah terisi otomatis dari kata kunci. Periksa jawaban, lalu ubah nilai kalau perlu.</span>
                    <button type="button" class="shrink-0 py-1 text-left font-semibold underline" @click="pakaiSemuaSaran">Kembalikan semua ke saran sistem</button>
                </div>
            </section>

            <div v-if="!soalList.length || !siswa.length" class="empty-state bg-white">
                <p class="text-sm font-semibold text-slate-600">
                    {{ !soalList.length ? 'Ujian ini tidak punya soal essay.' : 'Belum ada siswa yang mengumpulkan ujian.' }}
                </p>
                <Link :href="route('admin.ujian.hasil', ujian.id)" class="mt-3 inline-block text-xs font-semibold text-indigo-600 underline">Kembali ke hasil</Link>
            </div>

            <template v-else>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="(s, i) in soalList"
                        :key="s.id"
                        type="button"
                        class="choice bg-white !py-2.5"
                        :class="{ 'choice-active !bg-indigo-50': aktif === i }"
                        :aria-pressed="aktif === i"
                        @click="aktif = i"
                    >Soal {{ i + 1 }}</button>
                </div>

                <SoalInfo :soal="soal" :nomor="aktif + 1" :rata="rata" />

                <p v-if="submitted && adaSalah" class="alert alert-error">
                    Ada nilai kosong atau di luar rentang. Perbaiki dulu sebelum menyimpan.
                </p>
                <p v-if="pesanServer" class="alert alert-error">{{ pesanServer }}</p>

                <template v-for="s in siswa" :key="s.percobaan_id">
                    <JawabanCard
                        v-if="entri(s)"
                        :key="entri(s).id"
                        :siswa="s"
                        :jawaban="entri(s)"
                        :isian="nilai[entri(s).id]"
                        :soal="soal"
                        :diubah="diubah(entri(s))"
                        :salah="submitted && salah(entri(s))"
                        @saran="pakaiSaran(entri(s))"
                    />
                </template>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end">
                    <span class="text-center text-xs text-slate-400 sm:mr-auto">{{ jumlahDiubah }} nilai diubah dari saran sistem</span>
                    <Link :href="route('admin.ujian.hasil', ujian.id)" class="btn btn-outline">Kembali</Link>
                    <button type="button" class="btn btn-primary" :disabled="form.processing" @click="simpan">Simpan Semua Nilai</button>
                </div>
            </template>
        </div>
    </GuruLayout>
</template>