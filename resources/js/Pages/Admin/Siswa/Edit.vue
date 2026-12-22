<script setup>
import { Head, Link } from '@inertiajs/vue3';
import GuruLayout from '@/Layouts/GuruLayout.vue';
import SiswaForm from '@/Components/SiswaForm.vue';

defineProps({ siswa: Object, kelas: Array });
</script>

<template>
    <Head title="Ubah Siswa" />

    <GuruLayout>
        <template #title>Ubah Siswa</template>

        <div class="mx-auto max-w-4xl space-y-5">
            <div class="flex items-center gap-2 text-xs text-slate-400">
                <Link :href="route('admin.siswa.index')" class="hover:text-indigo-600">Data Siswa</Link>
                <span>/</span>
                <span class="font-medium text-slate-600">Ubah: {{ siswa.nama }}</span>
            </div>

            <SiswaForm :siswa="siswa" :kelas="kelas" />
        </div>
    </GuruLayout>
</template>
