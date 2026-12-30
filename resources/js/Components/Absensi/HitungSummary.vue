<script setup>
import { computed } from 'vue';

const props = defineProps({ hitung: Object, total: Number });

const persenHadir = computed(() => (props.total ? Math.round((props.hitung.hadir / props.total) * 100) : 0));
</script>

<template>
    <div class="grid grid-cols-2 gap-2 sm:gap-4 lg:grid-cols-5">
        <div class="summary border-slate-200 bg-white text-slate-500">
            <div class="summary-value text-slate-800">{{ total }}</div>
            Total siswa
        </div>
        <div class="summary border-emerald-100 bg-emerald-50 text-emerald-700">
            <div class="summary-value">{{ hitung.hadir }}</div>
            Hadir ({{ persenHadir }}%)
        </div>
        <div class="summary border-amber-100 bg-amber-50 text-amber-700">
            <div class="summary-value">{{ hitung.izin }}</div>
            Izin
        </div>
        <div class="summary border-sky-100 bg-sky-50 text-sky-700">
            <div class="summary-value">{{ hitung.sakit }}</div>
            Sakit
        </div>
        <div class="summary col-span-2 border-rose-100 bg-rose-50 text-rose-700 lg:col-span-1">
            <div class="summary-value">{{ hitung.alpa }}</div>
            Alpa
        </div>
    </div>
</template>