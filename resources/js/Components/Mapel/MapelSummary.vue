<script setup>
defineProps({ ringkas: { type: Object, required: true } });
</script>

<template>
    <div class="grid grid-cols-3 gap-2 sm:gap-4">
        <div class="summary border-slate-200 bg-white text-slate-500">
            <div class="summary-value text-slate-800">{{ ringkas.total }}</div>
            Total mapel
        </div>
        <div class="summary border-slate-200 bg-white text-slate-500">
            <div class="summary-value text-emerald-600">{{ ringkas.aktif }}</div>
            Aktif
        </div>
        <div class="summary border-slate-200 bg-white text-slate-500">
            <div class="summary-value text-slate-400">{{ ringkas.nonaktif }}</div>
            Nonaktif
        </div>
    </div>
</template>