<script setup>
import { computed, reactive } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import FilterLaporan from '@/Components/Laporan/FilterLaporan.vue';
import LembarLaporan from '@/Components/Laporan/LembarLaporan.vue';

const props = defineProps({
    filter: Object, semesterList: Array, kelasList: Array, mapelList: Array,
    judul: Array, baris: Array, kkm: { type: Number, default: null }, sekolah: Object,
});

const JENIS = { absensi: 'Rekap Absensi', nilai: 'Rekap Nilai', siswa: 'Data Siswa' };
const form = reactive({ ...props.filter });

const tampil = () => router.get(route('admin.laporan.index'), form, { preserveScroll: true });
const cetak = () => window.print();

// Unduhan dan keterangan mengikuti filter yang sedang ditampilkan (props), bukan isian form
const unduh = computed(() => {
    const terisi = Object.entries(props.filter).filter(([, v]) => v);

    return route('admin.laporan.excel', Object.fromEntries(terisi));
});

const keterangan = computed(() => [
    props.kelasList.find((k) => k.id === props.filter.kelas_id)?.nama,
    props.mapelList.find((m) => m.id === props.filter.mapel_id)?.nama,
    props.semesterList.find((s) => s.id === props.filter.semester_id)?.label,
].filter(Boolean).join(', '));
</script>

<template>
    <Head title="Laporan" />

    <GuruLayout>
        <template #title>Rekap & Laporan</template>

        <div class="space-y-5">
            <FilterLaporan
                :form="form"
                :jenis="JENIS"
                :semester-list="semesterList"
                :kelas-list="kelasList"
                :mapel-list="mapelList"
                @tampil="tampil"
            />

            <template v-if="baris.length">
                <div class="no-print flex justify-end gap-2">
                    <a :href="unduh" class="rounded-xl border border-emerald-600 px-4 py-2 text-sm font-bold text-emerald-700">Unduh Excel</a>
                    <button type="button" class="rounded-xl bg-[#873bee] px-4 py-2 text-sm font-bold text-white" @click="cetak">Cetak / PDF</button>
                </div>

                <LembarLaporan
                    :sekolah="sekolah"
                    :nama-laporan="JENIS[filter.jenis]"
                    :keterangan="keterangan"
                    :kkm="kkm"
                    :judul="judul"
                    :baris="baris"
                />
            </template>

            <p v-else class="no-print rounded-2xl border border-dashed border-slate-300 py-12 text-center text-sm text-slate-500">
                {{ filter.jenis === 'nilai' ? 'Pilih kelas dan mata pelajaran.' : 'Pilih kelas untuk menampilkan laporan.' }}
            </p>
        </div>
    </GuruLayout>
</template>

<style>
@media print {
    aside, header, main ~ *, .no-print { display: none !important; }
    main { padding: 0 !important; }
    [class*='lg:pl-72'] { padding-left: 0 !important; }
    .cetak { box-shadow: none !important; padding: 0 !important; }
}
</style>