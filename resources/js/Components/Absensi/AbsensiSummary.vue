<script setup>
defineProps({ ringkas: { type: Object, required: true } });
</script>

<template>
    <div class="grid grid-cols-3 gap-2 sm:gap-4">
        <div class="summary border-slate-200 bg-white text-slate-500">
            <div class="summary-value text-slate-800">{{ ringkas.total }}</div>
            Kelas diajar
        </div>
        <div class="summary border-emerald-100 bg-emerald-50 text-emerald-700">
            <div class="summary-value">{{ ringkas.sudah }}</div>
            Sudah diabsen hari ini
        </div>
        <div class="summary border-amber-100 bg-amber-50 text-amber-700">
            <div class="summary-value">{{ ringkas.belum }}</div>
            Belum diabsen hari ini
        </div>
    </div>
</template>