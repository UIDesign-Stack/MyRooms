<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import TerbitCard from '@/Components/TerbitCard.vue';
import FormInfo from '@/Components/Ujian/FormInfo.vue';
import FormJadwal from '@/Components/Ujian/FormJadwal.vue';
import FormSoal from '@/Components/Ujian/FormSoal.vue';
import FormPengaturan from '@/Components/Ujian/FormPengaturan.vue';
import BankSoalModal from '@/Components/Ujian/BankSoalModal.vue';
import { useUjianForm } from '@/Composables/useUjianForm';

const props = defineProps({
    ujian: { type: Object, default: null },
    semesterList: { type: Array, default: () => [] },
    mapelList: { type: Array, default: () => [] },
    bank: { type: Array, default: () => [] },
    semesterDefault: { type: Number, default: 0 },
});

const {
    editing, terkunci, semesterId, form, soal, notice, mapelOpsi, kelasOpsi, bankTersedia,
    boleh, tambahSoal, hapusSoal, pindah, ambilBank, errSoal, simpan,
} = useUjianForm(props);

const judul = editing ? 'Ubah Ujian' : 'Buat Ujian';
const showBank = ref(false);

function pilihDariBank(ids) {
    ambilBank(ids);
    showBank.value = false;
}
</script>

<template>
    <Head :title="judul" />

    <GuruLayout>
        <template #title>{{ judul }}</template>

        <div class="mx-auto max-w-3xl space-y-5">
            <nav class="breadcrumb">
                <Link :href="route('admin.ujian.index')" class="hover:text-indigo-600">Ujian</Link>
                <span>/</span>
                <span class="break-words font-medium text-slate-600">{{ editing ? `Ubah: ${ujian.judul}` : judul }}</span>
            </nav>

            <p v-if="terkunci" class="alert border-amber-200 bg-amber-50 !text-sm text-amber-800">
                Ujian ini sudah dikerjakan siswa. Mapel, kelas, komposisi, bobot, dan soal dikunci supaya hasilnya tidak rusak.
                Jadwal, durasi, pengaturan, dan status terbit masih bisa diubah.
            </p>

            <form class="space-y-5" @submit.prevent="simpan">
                <FormInfo
                    v-model:semester-id="semesterId"
                    :form="form"
                    :terkunci="terkunci"
                    :semester-list="semesterList"
                    :mapel-opsi="mapelOpsi"
                    :kelas-opsi="kelasOpsi"
                />
                <FormJadwal :form="form" />
                <FormSoal
                    :form="form"
                    :soal="soal"
                    :notice="notice"
                    :terkunci="terkunci"
                    :boleh="boleh"
                    :err-soal="errSoal"
                    @tambah="tambahSoal"
                    @hapus="hapusSoal"
                    @pindah="pindah"
                    @bank="showBank = true"
                />
                <FormPengaturan :form="form" :terkunci="terkunci" />
                <TerbitCard v-model="form.diterbitkan" keterangan="Ujian draft belum muncul di siswa" label-aktif="Terjadwal sesuai tanggal di atas" />

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Link :href="route('admin.ujian.index')" class="btn btn-outline">Batal</Link>
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Simpan Ujian' }}
                    </button>
                </div>
            </form>
        </div>

        <BankSoalModal
            v-if="showBank"
            :soal="bankTersedia"
            :ada-mapel="Boolean(form.mapel_id)"
            @tambah="pilihDariBank"
            @tutup="showBank = false"
        />
    </GuruLayout>
</template>