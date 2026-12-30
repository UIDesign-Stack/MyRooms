<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    mapel: Object,
    kelas: Object,
    tanggal: String,
    hariIni: String,
    sudahAda: Boolean,
});
defineEmits(['ganti']);
const dipilih = defineModel();

const tanggalPanjang = computed(() =>
    new Date(props.tanggal + 'T00:00:00').toLocaleDateString('id-ID', {
        weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
    }),
);
</script>

<template>
    <section class="card">
        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-400">
            <Link :href="route('admin.absensi.index')" class="hover:text-indigo-600">Absensi</Link>
            <span>/</span>
            <span class="font-medium text-slate-600">{{ mapel.nama }} · {{ kelas.nama }}</span>
        </div>

        <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <h2 class="text-xl font-bold text-slate-800">{{ mapel.nama }}</h2>
                <p class="mt-0.5 text-sm text-slate-500">Kelas {{ kelas.nama }} · {{ tanggalPanjang }}</p>
            </div>
            <label class="sm:w-48">
                <span class="form-label">Tanggal</span>
                <input v-model="dipilih" type="date" :max="hariIni" class="form-input" @change="$emit('ganti')" />
            </label>
        </div>

        <p v-if="sudahAda" class="alert alert-info mt-4">
            Absensi tanggal ini sudah pernah disimpan. Menyimpan lagi akan memperbarui datanya.
        </p>
    </section>
</template>