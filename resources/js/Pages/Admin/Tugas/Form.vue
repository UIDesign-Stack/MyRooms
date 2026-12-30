<script setup>
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import TerbitCard from '@/Components/TerbitCard.vue';
import FormInfo from '@/Components/Tugas/FormInfo.vue';
import FormPengumpulan from '@/Components/Tugas/FormPengumpulan.vue';
import { useTugasForm } from '@/Composables/useTugasForm';

const props = defineProps({
    tugas: { type: Object, default: null },
    semesterList: { type: Array, default: () => [] },
    mapelList: { type: Array, default: () => [] },
    semesterDefault: { type: Number, default: 0 },
});

const { editing, terkunci, semesterId, form, mapelOpsi, kelasOpsi, simpan } = useTugasForm(props);
const judul = editing ? 'Ubah Tugas' : 'Tambah Tugas';
</script>

<template>
    <Head :title="judul" />

    <GuruLayout>
        <template #title>{{ judul }}</template>

        <div class="mx-auto max-w-3xl space-y-5">
            <nav class="breadcrumb">
                <Link :href="route('admin.tugas.index')" class="hover:text-indigo-600">Tugas</Link>
                <span>/</span>
                <span class="break-words font-medium text-slate-600">{{ editing ? `Ubah: ${tugas.judul}` : judul }}</span>
            </nav>

            <p v-if="terkunci" class="alert border-amber-200 bg-amber-50 !text-sm text-amber-800">
                Tugas ini sudah dikumpulkan siswa, jadi mapel dan kelas dikunci. Judul, instruksi, batas waktu, dan pengaturan lain masih bisa diubah.
            </p>

            <form class="space-y-5" @submit.prevent="simpan">
                <FormInfo
                    v-model:semester-id="semesterId"
                    :form="form"
                    :tugas="tugas"
                    :terkunci="terkunci"
                    :semester-list="semesterList"
                    :mapel-opsi="mapelOpsi"
                    :kelas-opsi="kelasOpsi"
                />
                <FormPengumpulan :form="form" />
                <TerbitCard v-model="form.diterbitkan" keterangan="Tugas draft belum muncul di siswa" />

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Link :href="route('admin.tugas.index')" class="btn btn-outline">Batal</Link>
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Simpan Tugas' }}
                    </button>
                </div>
            </form>
        </div>
    </GuruLayout>
</template>