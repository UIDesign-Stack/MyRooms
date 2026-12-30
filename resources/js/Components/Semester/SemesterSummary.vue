<script setup>
defineProps({ ringkas: { type: Object, required: true } });
</script>

<template>
    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3 sm:gap-4">
        <div class="summary border-slate-200 bg-white text-slate-500">
            <div class="summary-value text-slate-800">{{ ringkas.total }}</div>
            Total semester
        </div>
        <div class="summary border-emerald-100 bg-emerald-50 text-emerald-700">
            <div class="break-words text-lg font-extrabold">{{ ringkas.aktif ?? 'Belum ada' }}</div>
            Semester aktif
        </div>
        <div class="summary border-indigo-100 bg-indigo-50 text-indigo-700">
            <div class="summary-value">{{ ringkas.mapel_aktif }}</div>
            Mapel di semester aktif
        </div>
    </div>
</template>