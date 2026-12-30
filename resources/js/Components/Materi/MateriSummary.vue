<script setup>
defineProps({ ringkas: { type: Object, required: true } });
</script>

<template>
    <div class="grid grid-cols-2 gap-2 sm:gap-4 lg:grid-cols-4">
        <div class="summary border-slate-200 bg-white text-slate-500">
            <div class="summary-value text-slate-800">{{ ringkas.total }}</div>
            Total materi
        </div>
        <div class="summary border-rose-100 bg-rose-50 text-rose-700">
            <div class="summary-value">{{ ringkas.file }}</div>
            File (PDF/Word)
        </div>
        <div class="summary border-violet-100 bg-violet-50 text-violet-700">
            <div class="summary-value">{{ ringkas.link }}</div>
            Link
        </div>
        <div class="summary border-emerald-100 bg-emerald-50 text-emerald-700">
            <div class="summary-value">{{ ringkas.teks }}</div>
            Ditulis di web
        </div>
    </div>
</template>