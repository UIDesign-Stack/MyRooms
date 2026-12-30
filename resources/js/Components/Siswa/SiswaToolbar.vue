<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    kelas: { type: Array, required: true },
    mengimpor: Boolean,
});
defineEmits(['impor']);

const search = defineModel('search');
const kelasId = defineModel('kelasId');
const status = defineModel('status');
</script>

<template>
    <div class="flex flex-col gap-3 lg:flex-row lg:flex-wrap lg:items-center">
        <input v-model="search" type="text" placeholder="Cari nama atau NIS..." aria-label="Cari siswa" class="form-input lg:max-w-xs" />

        <div class="grid grid-cols-2 gap-3 lg:flex">
            <select v-model="kelasId" aria-label="Kelas" class="form-input lg:w-40">
                <option value="">Semua kelas</option>
                <option v-for="k in kelas" :key="k.id" :value="k.id">{{ k.nama }}</option>
            </select>
            <select v-model="status" aria-label="Status" class="form-input lg:w-40">
                <option value="">Semua status</option>
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Nonaktif</option>
            </select>
        </div>

        <div class="grid grid-cols-2 gap-2 sm:flex sm:justify-end lg:ml-auto">
            <a :href="route('admin.siswa.templat')" class="btn btn-outline">Unduh templat</a>
            <label class="btn btn-success cursor-pointer focus-within:ring-2 focus-within:ring-emerald-300">
                {{ mengimpor ? 'Mengimpor...' : 'Impor Excel' }}
                <input type="file" accept=".xlsx,.xls" class="sr-only" :disabled="mengimpor" @change="$emit('impor', $event)" />
            </label>
            <Link :href="route('admin.siswa.create')" class="btn btn-primary col-span-2">+ Tambah Siswa</Link>
        </div>
    </div>
</template>