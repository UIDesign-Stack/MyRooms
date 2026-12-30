<script setup>
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import FormInfo from '@/Components/Materi/FormInfo.vue';
import FormIsi from '@/Components/Materi/FormIsi.vue';
import FormTerbit from '@/Components/Materi/FormTerbit.vue';
import { useMateriForm } from '@/Composables/useMateriForm';

const props = defineProps({
    materi: { type: Object, default: null },
    semesterList: { type: Array, default: () => [] },
    mapelList: { type: Array, default: () => [] },
    semesterDefault: { type: Number, default: 0 },
});

const { editing, semesterId, form, mapelOpsi, kelasOpsi, simpan } = useMateriForm(props);
const judul = editing ? 'Ubah Materi' : 'Tambah Materi';
</script>

<template>
    <Head :title="judul" />

    <GuruLayout>
        <template #title>{{ judul }}</template>

        <div class="mx-auto max-w-3xl space-y-5">
            <nav class="breadcrumb">
                <Link :href="route('admin.materi.index')" class="hover:text-indigo-600">Materi</Link>
                <span>/</span>
                <span class="break-words font-medium text-slate-600">{{ editing ? `Ubah: ${materi.judul}` : judul }}</span>
            </nav>

            <form class="space-y-5" @submit.prevent="simpan">
                <FormInfo
                    v-model:semester-id="semesterId"
                    :form="form"
                    :semester-list="semesterList"
                    :mapel-opsi="mapelOpsi"
                    :kelas-opsi="kelasOpsi"
                />
                <FormIsi :form="form" :materi="materi" />
                <FormTerbit :form="form" />

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Link :href="route('admin.materi.index')" class="btn btn-outline">Batal</Link>
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : editing ? 'Simpan Perubahan' : 'Simpan Materi' }}
                    </button>
                </div>
            </form>
        </div>
    </GuruLayout>
</template>