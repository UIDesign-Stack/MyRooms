<script setup>
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import InfoSection from '@/Components/Mapel/InfoSection.vue';
import KelasSection from '@/Components/Mapel/KelasSection.vue';
import StatusSection from '@/Components/Mapel/StatusSection.vue';
import { useMapelForm } from '@/Composables/useMapelForm';

const props = defineProps({
    mapel: { type: Object, default: null },
    semesterList: { type: Array, default: () => [] },
    kelasList: { type: Array, default: () => [] },
    semesterDefault: { type: Number, default: 0 },
});

const { editing, form, simpan } = useMapelForm(props);
</script>

<template>
    <Head :title="editing ? 'Ubah Mapel' : 'Tambah Mapel'" />

    <GuruLayout>
        <template #title>{{ editing ? 'Ubah Mata Pelajaran' : 'Tambah Mata Pelajaran' }}</template>

        <div class="mx-auto max-w-3xl space-y-5">
            <nav class="breadcrumb">
                <Link :href="route('admin.mapel.index')" class="hover:text-indigo-600">Mata Pelajaran</Link>
                <span>/</span>
                <span class="font-medium text-slate-600">{{ editing ? `Ubah: ${mapel.nama}` : 'Tambah Mapel' }}</span>
            </nav>

            <form class="space-y-5" @submit.prevent="simpan">
                <InfoSection :form="form" :mapel="mapel" :semester-list="semesterList" />
                <KelasSection :form="form" :kelas-list="kelasList" />
                <StatusSection :form="form" />

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Link :href="route('admin.mapel.index')" class="btn btn-outline">Batal</Link>
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        {{ editing ? 'Simpan Perubahan' : 'Simpan Mapel' }}
                    </button>
                </div>
            </form>
        </div>
    </GuruLayout>
</template>