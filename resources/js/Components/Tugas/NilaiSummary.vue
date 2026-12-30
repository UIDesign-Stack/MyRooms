<script setup>
defineProps({ ringkas: { type: Object, required: true } });
</script>

<template>
    <div class="grid grid-cols-2 gap-2 sm:gap-4 lg:grid-cols-5">
        <div class="summary border-slate-200 bg-white text-slate-500">
            <div class="summary-value text-slate-800">{{ ringkas.kumpul }}/{{ ringkas.total }}</div>
            Sudah mengumpulkan
        </div>
        <div class="summary border-slate-200 bg-white text-slate-500">
            <div class="summary-value text-slate-400">{{ ringkas.belum }}</div>
            Belum mengumpulkan
        </div>
        <div class="summary border-indigo-100 bg-indigo-50 text-indigo-700">
            <div class="summary-value">{{ ringkas.dinilai }}/{{ ringkas.dapatDinilai }}</div>
            Sudah dinilai
        </div>
        <div class="summary border-emerald-100 bg-emerald-50 text-emerald-700">
            <div class="summary-value">{{ ringkas.rata }}</div>
            Rata-rata nilai
        </div>
        <div class="summary col-span-2 border-rose-100 bg-rose-50 text-rose-700 lg:col-span-1">
            <div class="summary-value">{{ ringkas.belumTuntas }}</div>
            Belum tuntas (di bawah KKM)
        </div>
    </div>
</template>