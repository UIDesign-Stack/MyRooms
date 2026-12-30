<script setup>
import { ATTENDANCE } from '@/Composables/useDashboard';

defineProps({
    kehadiranSaya: { type: Object, required: true },
    nilaiSaya: { type: Array, required: true },
});
</script>

<template>
    <section class="grid-panels">
        <div class="card">
            <h3 class="section-title">Kehadiran Saya</h3>
            <p class="subtitle">Semester aktif</p>

            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div v-for="item in ATTENDANCE" :key="item.key" class="mini-stat">
                    <div class="text-2xl font-extrabold text-slate-800">{{ kehadiranSaya[item.key] ?? 0 }}</div>
                    <div class="mt-1 flex items-center justify-center gap-2 text-xs text-slate-500">
                        <span class="dot" :class="item.color"></span>
                        {{ item.label }}
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <h3 class="section-title">Nilai Tugas Terbaru</h3>
            <p class="subtitle">Tugas yang sudah dinilai</p>

            <div class="mt-5 space-y-3">
                <div v-for="(item, i) in nilaiSaya" :key="i" class="list-item justify-between">
                    <div class="min-w-0">
                        <h4 class="list-title">{{ item.judul }}</h4>
                        <p class="subtitle">{{ item.mapel }}</p>
                    </div>
                    <div class="score">{{ item.nilai }}</div>
                </div>

                <p v-if="!nilaiSaya.length" class="py-6 text-center text-xs text-slate-400">
                    Belum ada tugas yang dinilai.
                </p>
            </div>
        </div>
    </section>
</template>