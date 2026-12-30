<script setup>
defineProps({ ringkas: { type: Object, required: true } });
</script>

<template>
    <div class="grid grid-cols-3 gap-2 sm:gap-4">
        <div class="summary border-slate-200 bg-white text-slate-500">
            <div class="summary-value text-slate-800">{{ ringkas.total }}</div>
            Total kelas
        </div>
        <div class="summary border-indigo-100 bg-indigo-50 text-indigo-700">
            <div class="summary-value">{{ ringkas.siswa_aktif }}</div>
            Siswa aktif
        </div>
        <div class="summary border-amber-100 bg-amber-50 text-amber-700">
            <div class="summary-value">{{ ringkas.kosong }}</div>
            Kelas tanpa siswa
        </div>
    </div>
</template>