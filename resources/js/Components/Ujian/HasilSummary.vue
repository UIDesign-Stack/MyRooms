<script setup>
defineProps({ ringkas: { type: Object, required: true } });
</script>

<template>
    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-4 xl:grid-cols-6">
        <div class="summary border-slate-200 bg-white text-slate-500">
            <div class="summary-value text-slate-800">{{ ringkas.selesai }}/{{ ringkas.total }}</div>
            Sudah selesai
        </div>
        <div class="summary border-emerald-100 bg-emerald-50 text-emerald-700">
            <div class="summary-value">{{ ringkas.rata }}</div>
            Rata-rata nilai
        </div>
        <div class="summary border-indigo-100 bg-indigo-50 text-indigo-700">
            <div class="summary-value">{{ ringkas.tertinggi }}</div>
            Nilai tertinggi
        </div>
        <div class="summary border-rose-100 bg-rose-50 text-rose-700">
            <div class="summary-value">{{ ringkas.belum_tuntas }}</div>
            Belum tuntas (di bawah KKM)
        </div>
        <div class="summary border-amber-100 bg-amber-50 text-amber-700">
            <div class="summary-value">{{ ringkas.menunggu }}</div>
            Essay menunggu
        </div>
        <div class="summary border-slate-200 bg-white text-slate-500">
            <div class="summary-value text-slate-700">{{ ringkas.pelanggar }}</div>
            Siswa pindah tab
        </div>
    </div>
</template>