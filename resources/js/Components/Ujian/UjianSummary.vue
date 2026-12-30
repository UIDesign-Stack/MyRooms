<script setup>
defineProps({ ringkas: { type: Object, required: true } });
</script>

<template>
    <div class="grid grid-cols-2 gap-2 sm:gap-4 lg:grid-cols-4">
        <div class="summary border-slate-200 bg-white text-slate-500">
            <div class="summary-value text-slate-800">{{ ringkas.total }}</div>
            Total ujian
        </div>
        <div class="summary border-emerald-100 bg-emerald-50 text-emerald-700">
            <div class="summary-value">{{ ringkas.berlangsung }}</div>
            Sedang berlangsung
        </div>
        <div class="summary border-sky-100 bg-sky-50 text-sky-700">
            <div class="summary-value">{{ ringkas.terjadwal }}</div>
            Terjadwal
        </div>
        <div class="summary border-amber-100 bg-amber-50 text-amber-700">
            <div class="summary-value">{{ ringkas.essay }}</div>
            Essay perlu dikoreksi
        </div>
    </div>
</template>