<script setup>
defineProps({
    bars: { type: Array, required: true },
    total: { type: Number, required: true },
});
</script>

<template>
    <div class="card">
        <div class="card-header">
            <div>
                <h3 class="section-title">Kehadiran Siswa</h3>
                <p class="subtitle">Rekap absensi hari ini</p>
            </div>
            <div class="icon-box tone-emerald">✓</div>
        </div>

        <div class="mt-6 rounded-xl bg-slate-50 p-4">
            <div class="text-xs font-medium text-slate-500">Total Kehadiran Tercatat</div>
            <div class="mt-1 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-slate-800">{{ total }}</span>
                <span class="text-xs text-slate-400">siswa</span>
            </div>
            <div class="progress mt-4 h-3 bg-slate-200">
                <div v-for="bar in bars" :key="bar.key" class="progress-fill" :class="bar.color" :style="{ width: bar.pct + '%' }"></div>
            </div>
        </div>

        <div class="mt-6 space-y-5">
            <div v-for="bar in bars" :key="bar.key">
                <div class="card-header mb-2">
                    <div class="flex items-center gap-2 text-sm font-medium text-slate-600">
                        <span class="dot" :class="bar.color"></span>
                        {{ bar.label }}
                    </div>
                    <div class="text-sm font-bold text-slate-800">
                        {{ bar.value }}
                        <span class="text-xs font-normal text-slate-400">({{ bar.pct }}%)</span>
                    </div>
                </div>
                <div class="progress h-2 bg-slate-100">
                    <div class="progress-fill rounded-full" :class="bar.color" :style="{ width: bar.pct + '%' }"></div>
                </div>
            </div>
        </div>
    </div>
</template>